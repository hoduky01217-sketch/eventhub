<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\PaymentService;
use App\Services\RegistrationService;
use App\Services\WaitlistService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegistrationController extends Controller
{
    // Hiển thị các sự kiện User đã đăng ký
    public function index(Request $request)
    {
        abort_if($request->user()->role !== 'user', 403);

        $registrations = Registration::with([
            'event',
            'event.category'
        ])
        ->where('user_id', $request->user()->id)
        ->orderByDesc('registered_at')
        ->paginate(10);

        return view(
            'registrations.index',
            compact('registrations')
        );
    }

    // Xử lý đăng ký tham gia
    public function store(
        Request $request,
        Event $event,
        RegistrationService $service
    ) {
        abort_if($request->user()->role !== 'user', 403);

        if (config('eventhub.require_verified_email') &&
            !$request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        $method = $request->validate([
            'method' => ['sometimes', Rule::in(array_keys(Payment::METHODS))],
        ])['method'] ?? array_key_first(Payment::METHODS);

        $registration = $service->register($event, $request->user());

        if ($registration->status === 'pending_payment') {
            return redirect()->away(
                app(PaymentService::class)->start($registration, $method)
            );
        }

        return redirect()
            ->route('registrations.index')
            ->with('success', 'Đăng ký tham gia sự kiện thành công!');
    }

    // Vào danh sách chờ
    public function waitlist(
        Request $request,
        Event $event,
        WaitlistService $service
    ) {
        abort_if($request->user()->role !== 'user', 403);

        if (config('eventhub.require_verified_email') &&
            !$request->user()->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        $service->join($event, $request->user());

        return redirect()
            ->route('registrations.index')
            ->with('success', 'Bạn đã vào danh sách chờ. Chúng tôi sẽ gửi email khi có chỗ.');
    }

    // Xử lý hủy đăng ký
    public function destroy(
        Request $request,
        Registration $registration,
        RegistrationService $service
    ) {
        abort_if($request->user()->role !== 'user', 403);

        $service->cancel($registration, $request->user());

        $needsRefund = $registration->payments()
            ->where('status', 'refund_required')
            ->exists();

        return redirect()
            ->route('registrations.index')
            ->with('success', 'Hủy đăng ký thành công!' . ($needsRefund ? ' Ban tổ chức sẽ hoàn tiền cho bạn.' : ''));
    }
}
