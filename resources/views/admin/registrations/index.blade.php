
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
               class="text-blue-600 hover:underline text-sm">
                ← Quay lại quản lý sự kiện
            </a>

            @if(session('success'))
                <div class="bg-green-100 text-green-700 p-3 rounded mt-4">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-100 text-red-700 p-3 rounded mt-4">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Thống kê -->
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 mt-6 mb-7">

                <div class="bg-white rounded-2xl p-6 border shadow-sm">
                    <p class="text-slate-500 text-sm">Đã đăng ký</p>
                    <p class="text-3xl font-black text-blue-600 mt-2">
                        {{ $summary['registered'] }}
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-6 border shadow-sm">
                    <p class="text-slate-500 text-sm">Đã check-in</p>
                    <p class="text-3xl font-black text-emerald-600 mt-2">
                        {{ $summary['checkedIn'] }}
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-6 border shadow-sm">
                    <p class="text-slate-500 text-sm">Danh sách chờ</p>
                    <p class="text-3xl font-black text-amber-600 mt-2">
                        {{ $summary['waitlisted'] }}
                    </p>
                </div>

                <div class="bg-white rounded-2xl p-6 border shadow-sm">
                    <p class="text-slate-500 text-sm">Đã hủy</p>
                    <p class="text-3xl font-black text-rose-600 mt-2">
                        {{ $summary['cancelled'] }}
                    </p>
                </div>
            </div>

            <!-- Danh sách -->
            <div class="bg-white border rounded-2xl shadow-sm p-6">

                <div class="flex flex-wrap items-center
                            justify-between gap-4 mb-6">

                    <h3 class="text-lg font-bold">
                        Danh sách người tham gia
                    </h3>

                    <form method="GET" class="flex flex-wrap gap-3">
                        <input type="text"
                               name="q"
                               value="{{ request('q') }}"
                               placeholder="Tìm tên hoặc email..."
                               class="rounded-lg border-slate-300 text-sm">

                        <select name="status"
                                onchange="this.form.submit()"
                                class="rounded-lg border-slate-300 text-sm">

                            <option value="">Tất cả trạng thái</option>

                            @foreach(\App\Models\Registration::STATUSES as $value => $label)
                                <option value="{{ $value }}"
                                    @selected(request('status') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit"
                                class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm">
                            Tìm
                        </button>

                        <a href="{{ route('admin.events.registrations.export', ['event' => $event] + request()->only('q', 'status')) }}"
                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                            Xuất CSV
                        </a>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="p-3 text-left">Người tham gia</th>
                                <th class="p-3 text-left">Email</th>
                                <th class="p-3 text-left">Ngày đăng ký</th>
                                <th class="p-3 text-left">Trạng thái</th>
                                <th class="p-3 text-left">Check-in</th>
                                <th class="p-3 text-left">Thao tác</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse($registrations as $registration)
                                <tr class="hover:bg-slate-50">

                                    <td class="p-3 font-semibold">
                                        {{ $registration->user->name }}
                                    </td>

                                    <td class="p-3">
                                        {{ $registration->user->email }}
                                    </td>

                                    <td class="p-3">
                                        {{ $registration->registered_at->format('d/m/Y H:i') }}
                                    </td>

                                    <td class="p-3">
                                        <span class="{{ ['registered' => 'text-emerald-600', 'pending_payment' => 'text-amber-600', 'waitlisted' => 'text-amber-600'][$registration->status] ?? 'text-rose-600' }}">
                                            {{ $registration->statusLabel() }}
                                        </span>
                                    </td>

                                    <td class="p-3">
                                        @if($registration->checked_in_at)
                                            <span class="text-blue-600">
                                                {{ $registration->checked_in_at->format('d/m/Y H:i') }}
                                            </span>
                                        @else
                                            <span class="text-slate-400">
                                                Chưa check-in
                                            </span>
                                        @endif
                                    </td>

                                    <td class="p-3">
                                        @if($registration->status !== 'cancelled' && !$registration->checked_in_at && $event->ends_at->isFuture())
                                            <div class="flex gap-3">
                                                @if($event->status === 'published' && $registration->status === 'registered')
                                                    <form method="POST"
                                                          action="{{ route('admin.events.registrations.check-in', [$event, $registration]) }}"
                                                          onsubmit="return confirm('Xác nhận check-in cho người này?')">
                                                        @csrf
                                                        <button type="submit" class="text-blue-600 hover:underline">
                                                            Check-in
                                                        </button>
                                                    </form>
                                                @endif

                                                <form method="POST"
                                                      action="{{ route('admin.events.registrations.cancel', [$event, $registration]) }}"
                                                      onsubmit="return confirm('Hủy vé của người này? Họ sẽ nhận email thông báo.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-600 hover:underline">
                                                        {{ $registration->status === 'waitlisted' ? 'Xóa khỏi hàng chờ' : 'Hủy vé' }}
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
                                    <td colspan="6"
                                        class="p-8 text-center text-slate-500">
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
