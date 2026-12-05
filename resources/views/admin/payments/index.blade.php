<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-800">Thanh toán</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">

            @if(session('success'))
                <div class="bg-green-100 text-green-700 p-3 rounded mb-4">{{ session('success') }}</div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-7">
                <div class="bg-white rounded-2xl p-6 border shadow-sm">
                    <p class="text-slate-500 text-sm">Doanh thu</p>
                    <p class="text-3xl font-black text-emerald-600 mt-2">
                        {{ number_format($summary['revenue'], 0, ',', '.') }} ₫
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-6 border shadow-sm">
                    <p class="text-slate-500 text-sm">Cần hoàn tiền ({{ $summary['refundCount'] }} giao dịch)</p>
                    <p class="text-3xl font-black text-rose-600 mt-2">
                        {{ number_format($summary['refundAmount'], 0, ',', '.') }} ₫
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border shadow-sm p-6">

                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <h3 class="text-lg font-bold">Giao dịch MoMo</h3>

                    <form method="GET">
                        <select name="status" onchange="this.form.submit()" class="rounded-lg border-slate-300 text-sm">
                            <option value="">Tất cả trạng thái</option>
                            @foreach(\App\Models\Payment::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="p-3 text-left">Mã đơn</th>
                                <th class="p-3 text-left">Người mua</th>
                                <th class="p-3 text-left">Sự kiện</th>
                                <th class="p-3 text-left">Số tiền</th>
                                <th class="p-3 text-left">Trạng thái</th>
                                <th class="p-3 text-left">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($payments as $payment)
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3">
                                        <p class="font-mono text-xs">{{ $payment->order_id }}</p>
                                        <p class="text-xs text-slate-400">
                                            {{ $payment->created_at->format('d/m/Y H:i') }}
                                            @if($payment->trans_id) · MoMo {{ $payment->trans_id }} @endif
                                        </p>
                                    </td>
                                    <td class="p-3">{{ $payment->registration->user->name }}</td>
                                    <td class="p-3">{{ $payment->registration->event->title }}</td>
                                    <td class="p-3 whitespace-nowrap">{{ number_format($payment->amount, 0, ',', '.') }} ₫</td>
                                    <td class="p-3">{{ $payment->statusLabel() }}</td>
                                    <td class="p-3">
                                        @if($payment->status === 'refund_required')
                                            <form method="POST"
                                                  action="{{ route('admin.payments.refunded', $payment) }}"
                                                  onsubmit="return confirm('Bạn đã chuyển trả tiền cho người mua?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="text-blue-600 hover:underline">
                                                    Đã hoàn tiền
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-8 text-center text-slate-500">Chưa có giao dịch nào.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">{{ $payments->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
