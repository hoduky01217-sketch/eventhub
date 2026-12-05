<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status');

        $payments = Payment::with(['registration.user', 'registration.event'])
            ->when(
                array_key_exists($status, Payment::STATUSES),
                fn ($q) => $q->where('status', $status)
            )
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'revenue' => (int) Payment::where('status', 'paid')->sum('amount'),
            'refundCount' => Payment::where('status', 'refund_required')->count(),
            'refundAmount' => (int) Payment::where('status', 'refund_required')->sum('amount'),
        ];

        return view('admin.payments.index', compact('payments', 'summary'));
    }

    // Đánh dấu đã hoàn tiền thủ công (việc chuyển tiền làm bên VNPay)
    public function refunded(Payment $payment)
    {
        abort_unless($payment->status === 'refund_required', 422);

        $payment->forceFill(['status' => 'refunded'])->save();

        return back()->with('success', 'Đã đánh dấu hoàn tiền cho giao dịch ' . $payment->order_id . '.');
    }
}
