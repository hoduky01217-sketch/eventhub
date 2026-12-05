<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-slate-900">
            Quản lý sự kiện
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">

                <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Danh sách sự kiện</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Quản lý thông tin, trạng thái công bố và người tham gia</p>
                    </div>

                    <a href="{{ route('admin.events.create') }}"
                       class="inline-flex items-center gap-2 bg-[#D1410C] hover:bg-orange-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Thêm sự kiện</span>
                    </a>
                </div>

                @if(session('success'))
                    <div class="flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl mb-4 text-sm">
                        <i class="bi bi-check-circle-fill text-emerald-600" aria-hidden="true"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if(session('error'))
                    <div class="flex items-center gap-2 bg-rose-50 border border-rose-200 text-rose-800 p-3 rounded-xl mb-4 text-sm">
                        <i class="bi bi-exclamation-triangle-fill text-rose-600" aria-hidden="true"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="bg-rose-50 border border-rose-200 text-rose-800 p-3 rounded-xl mb-4 text-sm space-y-1">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="GET"
                      action="{{ route('admin.events.index') }}"
                      class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-6">

                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Tìm tên sự kiện..."
                           class="rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">

                    <select name="category_id"
                            class="rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">
                        <option value="">Tất cả chuyên mục</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>

                    <select name="status"
                            class="rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">
                        <option value="">Tất cả trạng thái</option>
                        <option value="draft" @selected(request('status') === 'draft')>Bản nháp</option>
                        <option value="published" @selected(request('status') === 'published')>Đã công bố</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Đã hủy</option>
                    </select>

                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold px-4 py-2 rounded-xl transition cursor-pointer">
                        <i class="bi bi-funnel" aria-hidden="true"></i>
                        <span>Lọc sự kiện</span>
                    </button>
                </form>

                <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3.5 text-left">Sự kiện</th>
                                <th class="px-4 py-3.5 text-left">Chuyên mục</th>
                                <th class="px-4 py-3.5 text-left">Bắt đầu</th>
                                <th class="px-4 py-3.5 text-left">Đăng ký</th>
                                <th class="px-4 py-3.5 text-left">Trạng thái</th>
                                <th class="px-4 py-3.5 text-right">Thao tác</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse($events as $event)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-3">
                                            @if($event->cover_image)
                                                <img src="{{ asset('storage/' . $event->cover_image) }}"
                                                     class="w-16 h-11 object-cover rounded-lg border border-slate-200 shrink-0"
                                                     alt="{{ $event->title }}">
                                            @else
                                                <div class="w-16 h-11 rounded-lg bg-orange-50 border border-orange-100 text-[#D1410C] flex items-center justify-center shrink-0">
                                                    <i class="bi bi-calendar-event" aria-hidden="true"></i>
                                                </div>
                                            @endif

                                            <div class="min-w-0">
                                                <p class="font-semibold text-slate-900 truncate max-w-[260px]">
                                                    {{ $event->title }}
                                                </p>
                                                <p class="text-xs text-slate-500 flex items-center gap-1 mt-0.5">
                                                    <i class="bi bi-geo-alt text-slate-400" aria-hidden="true"></i>
                                                    <span class="truncate max-w-[220px]">{{ $event->location }}</span>
                                                </p>
                                            </div>
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 text-slate-700">
                                            {{ $event->category->name }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap text-slate-600 font-medium">
                                        {{ $event->starts_at->format('d/m/Y H:i') }}
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                                            <i class="bi bi-people text-slate-400" aria-hidden="true"></i>
                                            {{ $event->registered_count }}/{{ $event->capacity }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if($event->status === 'published')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Công bố
                                            </span>
                                        @elseif($event->status === 'cancelled')
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                Đã hủy
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Bản nháp
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="flex justify-end items-center gap-1.5">
                                            <a href="{{ route('admin.events.registrations', $event) }}"
                                               title="Người tham gia"
                                               aria-label="Người tham gia"
                                               class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-orange-50 hover:text-[#D1410C] hover:border-orange-200 transition">
                                                <i class="bi bi-people" aria-hidden="true"></i>
                                            </a>

                                            <a href="{{ route('admin.events.edit', $event) }}"
                                               title="Chỉnh sửa sự kiện"
                                               aria-label="Chỉnh sửa sự kiện"
                                               class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-amber-50 hover:text-amber-700 hover:border-amber-200 transition">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </a>

                                            <form method="POST"
                                                  action="{{ route('admin.events.destroy', $event) }}"
                                                  onsubmit="return confirm('Bạn chắc chắn muốn xóa sự kiện?')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        title="Xóa sự kiện"
                                                        aria-label="Xóa sự kiện"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-rose-600 hover:bg-rose-50 hover:border-rose-200 transition cursor-pointer">
                                                    <i class="bi bi-trash3" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-8 text-center text-slate-500">
                                        Chưa có sự kiện nào.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">
                    {{ $events->links() }}
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
