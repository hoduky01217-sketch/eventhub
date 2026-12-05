<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Payment;
use App\Models\Registration;
use App\Notifications\RegistrationConfirmed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PaymentService
{
    public function __construct(
        private VnpayGateway $gateway,
        private WaitlistService $waitlist
    ) {
    }

    // Tạo giao dịch cho vé đang chờ thanh toán, trả về URL thanh toán VNPay
    public function start(Registration $registration, string $method = 'vnpay'): string
    {
        if ($registration->status !== 'pending_payment' ||
            !$registration->holdsSeat()) {
            $this->fail('Vé này không ở trạng thái chờ thanh toán.');
        }

        if (!$this->gateway->isConfigured()) {
            $this->fail('Hệ thống chưa cấu hình thanh toán VNPay.');
        }

        $event = $registration->event;

        // Dùng lại liên kết vừa tạo để tránh sinh nhiều giao dịch
        $recent = $registration->payments()
            ->where('status', 'pending')
            ->where('method', $method)
            ->where('amount', $event->price)
            ->whereNotNull('pay_url')
            ->where('created_at', '>', now()->subMinutes(10))
            ->latest('id')
            ->first();

        if ($recent) {
            return $recent->pay_url;
        }

        $payment = Payment::create([
            'registration_id' => $registration->id,
            'order_id' => 'EH-' . $registration->id . '-' . Str::lower(Str::random(12)),
            'amount' => $event->price,
            'method' => $method,
            'status' => 'pending',
        ]);

        try {
            $payUrl = $this->gateway->create(
                $payment->order_id,
                $payment->amount,
                'EventHub - ' . Str::limit($event->title, 100, ''),
                route('payments.vnpay.return'),
                request()->ip()
            );
        } catch (Throwable $e) {
            report($e);
            $payment->forceFill(['status' => 'failed', 'message' => 'Không tạo được giao dịch'])->save();
            $this->fail('Không tạo được liên kết thanh toán VNPay. Vui lòng thử lại.');
        }

        $payment->forceFill(['pay_url' => $payUrl])->save();

        return $payUrl;
    }

    // Xác thực chữ ký và cập nhật giao dịch khi VNPay trả kết quả qua Return/IPN
    public function handleCallback(Payment $payment, array $params): Payment
    {
        if (in_array($payment->status, Payment::SETTLED, true)) {
            return $payment;
        }

        if (!$this->gateway->verifySignature($params)) {
            return $payment;
        }

        $responseCode = (string) ($params['vnp_ResponseCode'] ?? '');
        $transactionStatus = (string) ($params['vnp_TransactionStatus'] ?? $responseCode);

        if ($responseCode === '00' && $transactionStatus === '00') {
            $this->settle($payment, [
                'amount' => (int) (($params['vnp_Amount'] ?? 0) / 100),
                'transId' => (string) ($params['vnp_TransactionNo'] ?? ''),
            ]);
        } elseif ($payment->status === 'pending') {
            $payment->forceFill([
                'status' => 'failed',
                'result_code' => (int) $responseCode,
                'message' => 'Giao dịch VNPay không thành công (mã ' . $responseCode . ')',
            ])->save();
        }

        return $payment->refresh();
    }

    // Đối chiếu một giao dịch với VNPay QueryDR. Ném lỗi nếu không hỏi được VNPay
    public function sync(Payment $payment): Payment
    {
        if (in_array($payment->status, Payment::SETTLED, true)) {
            return $payment;
        }

        $transactionDate = ($payment->created_at ?? now())
            ->timezone('Asia/Ho_Chi_Minh')
            ->format('YmdHis');

        $result = $this->gateway->query($payment->order_id, $transactionDate, request()->ip());
        $responseCode = (string) ($result['vnp_ResponseCode'] ?? '');
        $transactionStatus = (string) ($result['vnp_TransactionStatus'] ?? '');

        if ($responseCode === '00' && $transactionStatus === '00') {
            $this->settle($payment, [
                'amount' => (int) (($result['vnp_Amount'] ?? 0) / 100),
                'transId' => (string) ($result['vnp_TransactionNo'] ?? ''),
            ]);
        } elseif ($responseCode !== '91' && $transactionStatus !== '01' && $payment->status === 'pending') {
            $payment->forceFill([
                'status' => 'failed',
                'result_code' => (int) ($transactionStatus !== '' ? $transactionStatus : $responseCode),
                'message' => Str::limit((string) ($result['vnp_Message'] ?? ''), 250, ''),
            ])->save();
        }

        return $payment->refresh();
    }

    // Đối chiếu mọi giao dịch chưa ngã ngũ của một vé
    public function syncRegistration(Registration $registration): void
    {
        $registration->payments()
            ->whereNotIn('status', Payment::SETTLED)
            ->where('created_at', '>', now()->subDays(2))
            ->latest('id')
            ->limit(5)
            ->get()
            ->each(fn (Payment $payment) => $this->sync($payment));
    }

    // Chạy định kỳ: xác nhận giao dịch bị bỏ sót và thu hồi chỗ quá hạn
    public function expireOverdue(): int
    {
        // Người trả tiền muộn sau khi chỗ đã bị thu hồi
        Payment::where('status', 'expired')
            ->where('created_at', '>', now()->subHours(3))
            ->get()
            ->each(function (Payment $payment) {
                try {
                    $this->sync($payment);
                } catch (Throwable $e) {
                    report($e);
                }
            });

        $released = 0;

        $overdue = Registration::where('status', 'pending_payment')
            ->where('payment_expires_at', '<=', now())
            ->get();

        foreach ($overdue as $registration) {
            try {
                $this->syncRegistration($registration);
            } catch (Throwable $e) {
                // Chưa hỏi được VNPay thì để lần chạy sau, tránh hủy nhầm
                report($e);
                continue;
            }

            if ($this->release($registration)) {
                $released++;
                $this->waitlist->promote($registration->event_id);
            }
        }

        return $released;
    }

    // Ghi nhận tiền đã về và cấp vé nếu còn hợp lệ
    private function settle(Payment $payment, array $result): void
    {
        $confirmed = DB::transaction(function () use ($payment, $result) {

            $eventId = $payment->registration->event_id;

            $event = Event::whereKey($eventId)->lockForUpdate()->firstOrFail();

            $registration = Registration::whereKey($payment->registration_id)
                ->lockForUpdate()
                ->firstOrFail();

            $payment = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();

            // Đã xử lý ở lần gọi khác (trang quay về và IPN đến cùng lúc)
            if (in_array($payment->status, Payment::SETTLED, true)) {
                return null;
            }

            $amountMatches = (int) ($result['amount'] ?? 0) === $payment->amount;

            $seatAvailable = $registration->status === 'pending_payment' && $registration->holdsSeat()
                ? true
                : $registration->status !== 'registered'
                    && $event->registrations()->occupying()
                        ->whereKeyNot($registration->id)
                        ->count() < $event->capacity;

            $canIssue = $amountMatches
                && $payment->status !== 'cancelled'
                && $registration->user && !$registration->user->trashed()
                && $event->status === 'published'
                && $event->ends_at->isFuture()
                && $seatAvailable;

            $payment->forceFill([
                'status' => $canIssue ? 'paid' : 'refund_required',
                'result_code' => 0,
                'trans_id' => (string) ($result['transId'] ?? ''),
                'message' => $amountMatches ? null : 'Số tiền không khớp',
                'paid_at' => now(),
            ])->save();

            if (!$canIssue) {
                Log::warning('Giao dịch VNPay cần hoàn tiền', ['order_id' => $payment->order_id]);

                return null;
            }

            $registration->forceFill([
                'status' => 'registered',
                'qr_token' => Str::random(64),
                'registered_at' => now(),
                'payment_expires_at' => null,
                'cancelled_at' => null,
                'reminder_sent_at' => null,
            ])->save();

            return $registration;

        }, 3);

        $confirmed?->user->notify(new RegistrationConfirmed($confirmed));
    }

    // Thu hồi chỗ của vé quá hạn thanh toán
    private function release(Registration $registration): bool
    {
        return DB::transaction(function () use ($registration) {

            Event::whereKey($registration->event_id)->lockForUpdate()->firstOrFail();

            $registration = Registration::whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($registration->status !== 'pending_payment' || $registration->holdsSeat()) {
                return false;
            }

            $registration->forceFill([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'payment_expires_at' => null,
            ])->save();

            $registration->payments()
                ->where('status', 'pending')
                ->update(['status' => 'expired']);

            return true;

        }, 3);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['registration' => $message]);
    }
}
