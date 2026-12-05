<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Registration;
use App\Services\PaymentService;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Throwable;

class PaymentController extends Controller
{
    // Thanh toán hoặc thanh toán lại cho vé đang chờ
    public function pay(
        Request $request,
        Registration $registration,
        RegistrationService $registrations,
        PaymentService $payments
    ) {
        $this->ensureOwner($request, $registration);
        abort_unless($registration->status === 'pending_payment', 404);

        $data = $request->validate([
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
        ]);

        // Gia hạn giữ chỗ nếu đã quá hạn mà vẫn còn chỗ
        $registration = $registrations->register($registration->event, $request->user());

        if ($registration->status !== 'pending_payment') {
            return redirect()
                ->route('registrations.index')
                ->with('success', 'Đăng ký tham gia sự kiện thành công!');
        }

        return redirect()->away($payments->start($registration, $data['method']));
    }

    // Người dùng tự yêu cầu kiểm tra lại
    public function check(
        Request $request,
        Registration $registration,
        PaymentService $payments
    ): RedirectResponse {
        $this->ensureOwner($request, $registration);

        try {
            $payments->syncRegistration($registration);
        } catch (Throwable $e) {
            report($e);

            return $this->backToList('error', 'Chưa hỏi được MoMo, vui lòng thử lại sau.');
        }

        return $registration->refresh()->status === 'registered'
            ? $this->backToList('success', 'Thanh toán thành công, vé của bạn đã sẵn sàng.')
            : $this->backToList('error', 'Chưa ghi nhận được thanh toán cho vé này.');
    }

    // Trình duyệt quay về từ MoMo. Tham số trên URL không được tin cậy:
    // chỉ dùng orderId rồi hỏi lại MoMo
    public function momoReturn(Request $request, PaymentService $payments): RedirectResponse
    {
        $payment = $this->findPayment($request);

        if (!$payment) {
            return $this->backToList('error', 'Không tìm thấy giao dịch.');
        }

        try {
            $payment = $payments->sync($payment);
        } catch (Throwable $e) {
            report($e);

            return $this->backToList('error', 'Chưa xác nhận được giao dịch. Hãy bấm "Kiểm tra thanh toán" sau ít phút.');
        }

        return match ($payment->status) {
            'paid' => $this->backToList('success', 'Thanh toán thành công, vé của bạn đã sẵn sàng.'),
            'refund_required' => $this->backToList('error', 'Đã nhận tiền nhưng không cấp được vé. Ban tổ chức sẽ hoàn tiền cho bạn.'),
            'pending' => $this->backToList('error', 'Giao dịch đang được xử lý. Hãy bấm "Kiểm tra thanh toán" sau ít phút.'),
            default => $this->backToList('error', 'Thanh toán chưa thành công. Bạn có thể thử lại.'),
        };
    }

    // MoMo gọi từ máy chủ (chỉ đến được khi web có địa chỉ công khai)
    public function momoIpn(Request $request, PaymentService $payments): Response
    {
        $payment = $this->findPayment($request);

        if ($payment) {
            $payments->sync($payment);
        }

        return response()->noContent();
    }

    private function findPayment(Request $request): ?Payment
    {
        $orderId = $request->input('orderId');

        return is_string($orderId)
            ? Payment::where('order_id', $orderId)->first()
            : null;
    }

    private function ensureOwner(Request $request, Registration $registration): void
    {
        abort_unless(
            $request->user()->role === 'user' &&
            (int) $registration->user_id === (int) $request->user()->id,
            403
        );
    }

    private function backToList(string $type, string $message): RedirectResponse
    {
        return redirect()->route('registrations.index')->with($type, $message);
    }
}
