<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">
                Người tham gia sự kiện
            </h2>
            <p class="text-sm text-slate-500 mt-1">
                {{ $event->title }}
            </p>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">

            <a href="{{ route('admin.events.index') }}"
               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 hover:text-[#D1410C] hover:border-orange-200 text-xs font-semibold transition">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
                <span>Quay lại quản lý sự kiện</span>
            </a>

            @if(session('success'))
                <div class="flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl mt-4 text-sm">
                    <i class="bi bi-check-circle-fill text-emerald-600" aria-hidden="true"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="bg-rose-50 border border-rose-200 text-rose-800 p-3 rounded-xl mt-4 text-sm space-y-1">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Thống kê -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mt-6 mb-7">
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                    <p class="text-slate-500 text-sm font-medium">Đã đăng ký</p>
                    <p class="text-3xl font-bold text-[#D1410C] mt-2">{{ $summary['registered'] }}</p>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                    <p class="text-slate-500 text-sm font-medium">Đã check-in</p>
                    <p class="text-3xl font-bold text-emerald-600 mt-2">{{ $summary['checkedIn'] }}</p>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                    <p class="text-slate-500 text-sm font-medium">Danh sách chờ</p>
                    <p class="text-3xl font-bold text-amber-600 mt-2">{{ $summary['waitlisted'] }}</p>
                </div>

                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs">
                    <p class="text-slate-500 text-sm font-medium">Đã hủy</p>
                    <p class="text-3xl font-bold text-rose-600 mt-2">{{ $summary['cancelled'] }}</p>
                </div>
            </div>

            <!-- Danh sách -->
            <div class="bg-white border border-slate-200/80 rounded-2xl shadow-xs p-6">

                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <h3 class="text-lg font-bold text-slate-900">
                        Danh sách người tham gia
                    </h3>

                    <form method="GET" class="flex flex-wrap gap-2.5">
                        <input type="text"
                               name="q"
                               value="{{ request('q') }}"
                               placeholder="Tìm tên hoặc email..."
                               class="rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">

                        <select name="status"
                                onchange="this.form.submit()"
                                class="rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">
                            <option value="">Tất cả trạng thái</option>
                            @foreach(\App\Models\Registration::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected(request('status') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit"
                                class="inline-flex items-center gap-1.5 bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 rounded-xl text-sm font-semibold transition cursor-pointer">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span>Tìm</span>
                        </button>

                        <a href="{{ route('admin.events.registrations.export', ['event' => $event] + request()->only('q', 'status')) }}"
                           class="inline-flex items-center gap-1.5 bg-[#D1410C] hover:bg-orange-700 text-white px-4 py-2 rounded-xl text-sm font-semibold transition">
                            <i class="bi bi-download" aria-hidden="true"></i>
                            <span>Xuất CSV</span>
                        </a>
                    </form>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3.5 text-left">Người tham gia</th>
                                <th class="px-4 py-3.5 text-left">Email</th>
                                <th class="px-4 py-3.5 text-left">Ngày đăng ký</th>
                                <th class="px-4 py-3.5 text-left">Trạng thái</th>
                                <th class="px-4 py-3.5 text-left">Check-in</th>
                                <th class="px-4 py-3.5 text-right">Thao tác</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse($registrations as $registration)
                                @php
                                    $regBadge = match($registration->status) {
                                        'registered' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'pending_payment' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'waitlisted' => 'bg-sky-50 text-sky-700 border-sky-200',
                                        default => 'bg-rose-50 text-rose-700 border-rose-200',
                                    };
                                    $regDot = match($registration->status) {
                                        'registered' => 'bg-emerald-500',
                                        'pending_payment' => 'bg-amber-500',
                                        'waitlisted' => 'bg-sky-500',
                                        default => 'bg-rose-500',
                                    };
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-4 py-3.5 font-semibold text-slate-900">
                                        {{ $registration->user->name }}
                                    </td>

                                    <td class="px-4 py-3.5 text-slate-600">
                                        {{ $registration->user->email }}
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-600">
                                        {{ $registration->registered_at->format('d/m/Y H:i') }}
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border {{ $regBadge }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $regDot }}"></span>
                                            {{ $registration->statusLabel() }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if($registration->checked_in_at)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i class="bi bi-check2-circle" aria-hidden="true"></i>
                                                {{ $registration->checked_in_at->format('d/m H:i') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-500">
                                                Chưa check-in
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                        @if($registration->status !== 'cancelled' && !$registration->checked_in_at && $event->ends_at->isFuture())
                                            <div class="inline-flex items-center gap-1.5">
                                                @if($event->status === 'published' && $registration->status === 'registered')
                                                    <form method="POST"
                                                          action="{{ route('admin.events.registrations.check-in', [$event, $registration]) }}"
                                                          onsubmit="return confirm('Xác nhận check-in cho người này?')">
                                                        @csrf
                                                        <button type="submit"
                                                                title="Xác nhận check-in"
                                                                aria-label="Xác nhận check-in"
                                                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-emerald-600 hover:bg-emerald-50 hover:border-emerald-200 transition cursor-pointer">
                                                            <i class="bi bi-check2-square" aria-hidden="true"></i>
                                                        </button>
                                                    </form>
                                                @endif

                                                <form method="POST"
                                                      action="{{ route('admin.events.registrations.cancel', [$event, $registration]) }}"
                                                      onsubmit="return confirm('Hủy vé của người này? Họ sẽ nhận email thông báo.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            title="{{ $registration->status === 'waitlisted' ? 'Xóa khỏi hàng chờ' : 'Hủy vé' }}"
                                                            aria-label="{{ $registration->status === 'waitlisted' ? 'Xóa khỏi hàng chờ' : 'Hủy vé' }}"
                                                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-rose-600 hover:bg-rose-50 hover:border-rose-200 transition cursor-pointer">
                                                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-8 text-center text-slate-500">
                                        {{ request()->filled('q') || request()->filled('status') ? 'Không tìm thấy kết quả phù hợp.' : 'Chưa có người tham gia.' }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">
                    {{ $registrations->links() }}
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
