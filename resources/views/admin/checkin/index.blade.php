
<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-800">
            Check-in sự kiện bằng QR Code
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">

            @if(session('success'))
                <div class="bg-green-100 text-green-700 p-3 rounded mb-4">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <!-- Chọn sự kiện đang soát vé -->
            <div class="bg-white rounded-2xl shadow p-6 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                    <form method="GET" action="{{ route('admin.checkin.index') }}">
                        <label for="event-select" class="block font-bold mb-2">
                            Sự kiện đang soát vé
                        </label>
                        <select id="event-select"
                                name="event_id"
                                onchange="this.form.submit()"
                                class="w-full rounded-lg border-gray-300">
                            <option value="">Tất cả sự kiện</option>
                            @foreach($events as $event)
                                <option value="{{ $event->id }}"
                                    @selected($selectedEvent?->id === $event->id)>
                                    {{ $event->title }} ({{ $event->starts_at->format('d/m/Y H:i') }})
                                </option>
                            @endforeach
                        </select>
                    </form>

                    @if($selectedEvent)
                        <form method="GET"
                              action="{{ route('admin.checkin.index') }}">
                            <input type="hidden" name="event_id" value="{{ $selectedEvent->id }}">
                            <label for="participant-search" class="block font-bold mb-2">
                                Không có mã QR? Tìm theo tên hoặc email
                            </label>
                            <div class="flex gap-3">
                                <input type="text"
                                       id="participant-search"
                                       name="q"
                                       value="{{ request('q') }}"
                                       required
                                       minlength="2"
                                       class="flex-1 rounded-lg border-gray-300">
                                <button type="submit"
                                        class="bg-gray-800 text-white px-5 py-2 rounded-lg">
                                    Tìm
                                </button>
                            </div>
                        </form>
                    @else
                        <p class="text-sm text-gray-500 self-center">
                            Chọn một sự kiện để chỉ nhận vé của sự kiện đó và
                            check-in thủ công theo tên hoặc email.
                        </p>
                    @endif

                </div>

                @if($matches !== null)
                    <div class="mt-5 divide-y border-t">
                        @forelse($matches as $match)
                            <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="font-semibold">{{ $match->user->name }}</p>
                                    <p class="text-xs text-gray-500">{{ $match->user->email }}</p>
                                </div>

                                @if($match->checked_in_at)
                                    <span class="text-sm text-green-700">
                                        Đã check-in lúc {{ $match->checked_in_at->format('d/m/Y H:i') }}
                                    </span>
                                @else
                                    <form method="POST"
                                          action="{{ route('admin.checkin.manual', [$selectedEvent, $match]) }}"
                                          onsubmit="return confirm('Xác nhận check-in cho người này?')">
                                        @csrf
                                        <button type="submit"
                                                class="bg-[#D1410C] hover:bg-orange-700 text-white px-4 py-2 rounded-lg text-sm">
                                            Check-in
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="py-3 text-sm text-gray-500">Không tìm thấy người có vé phù hợp.</p>
                        @endforelse
                    </div>
                @endif
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Khu vực quét QR -->
                <div class="lg:col-span-2 bg-white rounded-2xl
                            shadow p-6">

                    <h3 class="text-xl font-bold mb-2">
                        Quét vé tham gia
                    </h3>

                    <p class="text-gray-500 text-sm mb-5">
                        Đưa QR Code của người tham gia vào camera.
                    </p>

                    <!-- Camera -->
                    <div class="bg-gray-900 rounded-xl overflow-hidden">
                        <video id="qr-video"
                               class="w-full max-h-96 object-contain"
                               playsinline muted></video>
                    </div>

                    <div class="flex flex-wrap gap-3 mt-5">

                        <button id="start-camera" type="button"
                                class="bg-[#D1410C] hover:bg-orange-700
                                       text-white px-5 py-3 rounded-lg">
                            Bật camera
                        </button>

                        <button id="stop-camera" type="button"
                                class="bg-gray-200 hover:bg-gray-300
                                       px-5 py-3 rounded-lg">
                            Tắt camera
                        </button>
                    </div>

                    <!-- Hiển thị kết quả -->
                    <div id="scan-result"
                         role="status"
                         aria-live="polite"
                         class="mt-6 p-4 rounded-lg bg-gray-100 text-gray-700">
                        Chưa quét mã QR.
                    </div>

                    <!-- Nhập mã thủ công -->
                    <div class="border-t mt-8 pt-6">

                        <h4 class="font-bold mb-3">
                            Nhập mã vé thủ công
                        </h4>

                        <form id="checkin-form"
                              data-url="{{ route('admin.checkin.store') }}"
                              data-event-id="{{ $selectedEvent?->id }}">

                            <label for="token-input"
                                   class="block text-sm text-gray-600 mb-2">
                                Mã vé gồm 64 ký tự
                            </label>

                            <input type="text"
                                   id="token-input"
                                   maxlength="64"
                                   autocomplete="off"
                                   placeholder="Nhập mã QR Token..."
                                   class="w-full rounded-lg border-gray-300">

                            <button type="submit"
                                    class="mt-3 bg-emerald-600
                                           hover:bg-emerald-700 text-white
                                           px-5 py-3 rounded-lg">
                                Xác nhận check-in
                            </button>

                        </form>
                    </div>

                </div>

                <!-- Thống kê -->
                <div class="bg-white rounded-2xl shadow p-6 h-fit">

                    <h3 class="text-lg font-bold mb-5">
                        Thống kê check-in
                    </h3>

                    <div class="bg-green-50 rounded-xl p-5 text-center">
                        <p class="text-sm text-green-700">
                            {{ $selectedEvent ? 'Đã check-in' : 'Tổng lượt đã check-in' }}
                        </p>

                        <p class="text-4xl font-extrabold
                                  text-green-700 mt-2">
                            {{ $checkedInCount }}
                        </p>
                        <p class="text-sm text-green-700 mt-1">
                            trên {{ $registeredCount }} vé còn hiệu lực
                        </p>
                    </div>

                    <div class="mt-6 text-sm text-gray-500">
                        Dữ liệu được cập nhật khi tải lại trang.
                    </div>

                    <button type="button"
                            onclick="window.location.reload()"
                            class="mt-4 w-full border rounded-lg py-2
                                   hover:bg-gray-50">
                        Làm mới thống kê
                    </button>
                </div>

            </div>

            <!-- Danh sách check-in gần đây -->
            <div class="bg-white rounded-2xl shadow p-6 mt-6">

                <h3 class="text-lg font-bold mb-5">
                    Những lượt check-in gần đây
                </h3>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="p-3 text-left">Người tham gia</th>
                                <th class="p-3 text-left">Sự kiện</th>
                                <th class="p-3 text-left">Thời gian</th>
                                <th class="p-3 text-left">Trạng thái</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($recentCheckIns as $registration)
                                <tr class="border-b">
                                    <td class="p-3">
                                        {{ $registration->user->name }}
                                    </td>

                                    <td class="p-3">
                                        {{ $registration->event->title }}
                                    </td>

                                    <td class="p-3">
                                        {{ $registration->checked_in_at->format('d/m/Y H:i:s') }}
                                    </td>

                                    <td class="p-3">
                                        <span class="text-green-600 font-medium">
                                            Thành công
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4"
                                        class="p-6 text-center text-gray-500">
                                        Chưa có lượt check-in nào.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>

        </div>
    </div>

    @vite('resources/js/checkin.js')
</x-app-layout>
