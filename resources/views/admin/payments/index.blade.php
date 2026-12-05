<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-slate-900">Thanh toán</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">

            @if(session('success'))
                <div class="flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl mb-4 text-sm">
                    <i class="bi bi-check-circle-fill text-emerald-600" aria-hidden="true"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-7">
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                    <p class="text-slate-500 text-sm font-medium">Doanh thu</p>
                    <p class="text-3xl font-bold text-emerald-600 mt-2">
                        {{ number_format($summary['revenue'], 0, ',', '.') }} ₫
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                    <p class="text-slate-500 text-sm font-medium">Cần hoàn tiền ({{ $summary['refundCount'] }} giao dịch)</p>
                    <p class="text-3xl font-bold text-rose-600 mt-2">
                        {{ number_format($summary['refundAmount'], 0, ',', '.') }} ₫
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">

                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Giao dịch VNPay</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Theo dõi trạng thái thanh toán và hoàn tiền</p>
                    </div>

                    <form method="GET">
                        <select name="status"
                                onchange="this.form.submit()"
                                class="rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">
                            <option value="">Tất cả trạng thái</option>
                            @foreach(\App\Models\Payment::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3.5 text-left">Mã đơn</th>
                                <th class="px-4 py-3.5 text-left">Người mua</th>
                                <th class="px-4 py-3.5 text-left">Sự kiện</th>
                                <th class="px-4 py-3.5 text-left">Số tiền</th>
                                <th class="px-4 py-3.5 text-left">Trạng thái</th>
                                <th class="px-4 py-3.5 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($payments as $payment)
                                @php
                                    $badgeStyle = match($payment->status) {
                                        'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'pending' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'refund_required' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        'refunded' => 'bg-sky-50 text-sky-700 border-sky-200',
                                        default => 'bg-slate-100 text-slate-600 border-slate-200',
                                    };
                                    $dotStyle = match($payment->status) {
                                        'paid' => 'bg-emerald-500',
                                        'pending' => 'bg-amber-500',
                                        'refund_required' => 'bg-rose-500',
                                        'refunded' => 'bg-sky-500',
                                        default => 'bg-slate-400',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-4 py-3.5">
                                        <p class="font-mono text-xs font-semibold text-slate-900">{{ $payment->order_id }}</p>
                                        <p class="text-xs text-slate-400 mt-0.5">
                                            {{ $payment->created_at->format('d/m/Y H:i') }}
                                            @if($payment->trans_id) · VNPay {{ $payment->trans_id }} @endif
                                        </p>
                                    </td>
                                    <td class="px-4 py-3.5 font-medium text-slate-800">{{ $payment->registration->user->name }}</td>
                                    <td class="px-4 py-3.5 text-slate-600">{{ $payment->registration->event->title }}</td>
                                    <td class="px-4 py-3.5 whitespace-nowrap font-semibold text-slate-900">{{ number_format($payment->amount, 0, ',', '.') }} ₫</td>
                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeStyle }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $dotStyle }}"></span>
                                            {{ $payment->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                        @if($payment->status === 'refund_required')
                                            <form method="POST"
                                                  action="{{ route('admin.payments.refunded', $payment) }}"
                                                  class="inline-block"
                                                  onsubmit="return confirm('Bạn đã chuyển trả tiền cho người mua?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        title="Xác nhận đã hoàn tiền"
                                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold transition cursor-pointer">
                                                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                                    <span>Đã hoàn tiền</span>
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
