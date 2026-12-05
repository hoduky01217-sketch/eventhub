<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-slate-900">
            Quản lý chuyên mục
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">

                <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Danh sách chuyên mục</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Phân loại các nhóm sự kiện hiển thị trên hệ thống</p>
                    </div>

                    <a href="{{ route('admin.categories.create') }}"
                       class="inline-flex items-center gap-2 bg-[#D1410C] hover:bg-orange-700 text-white text-sm font-semibold px-4 py-2 rounded-xl transition">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Thêm chuyên mục</span>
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

                <form method="GET"
                      action="{{ route('admin.categories.index') }}"
                      class="flex gap-2.5 mb-6">
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Tìm tên chuyên mục..."
                           class="rounded-xl border-slate-300 text-sm flex-1 focus:border-[#D1410C] focus:ring-[#D1410C]">

                    <button type="submit"
                            class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold px-4 py-2 rounded-xl transition cursor-pointer">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <span>Tìm kiếm</span>
                    </button>
                </form>

                <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3.5 text-left">ID</th>
                                <th class="px-4 py-3.5 text-left">Tên chuyên mục</th>
                                <th class="px-4 py-3.5 text-left">Số sự kiện</th>
                                <th class="px-4 py-3.5 text-left">Trạng thái</th>
                                <th class="px-4 py-3.5 text-right">Thao tác</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse($categories as $category)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-4 py-3.5 font-mono text-xs text-slate-500">#{{ $category->id }}</td>

                                    <td class="px-4 py-3.5">
                                        <p class="font-semibold text-slate-900">{{ $category->name }}</p>
                                        @if($category->name_en)
                                            <p class="text-xs text-slate-400 mt-0.5">EN: {{ $category->name_en }}</p>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold bg-slate-100 text-slate-700">
                                            {{ $category->events_count }} sự kiện
                                        </span>
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if($category->is_active)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Hoạt động
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                                Đã ẩn
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        <div class="flex justify-end items-center gap-1.5">
                                            <a href="{{ route('admin.categories.edit', $category) }}"
                                               title="Chỉnh sửa chuyên mục"
                                               aria-label="Chỉnh sửa chuyên mục"
                                               class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-amber-50 hover:text-amber-700 hover:border-amber-200 transition">
                                                <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                            </a>

                                            <form method="POST"
                                                  action="{{ route('admin.categories.destroy', $category) }}"
                                                  onsubmit="return confirm('Bạn chắc chắn muốn xóa?')">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        title="Xóa chuyên mục"
                                                        aria-label="Xóa chuyên mục"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-rose-600 hover:bg-rose-50 hover:border-rose-200 transition cursor-pointer">
                                                    <i class="bi bi-trash3" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-slate-500">
                                        Chưa có chuyên mục nào.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">
                    {{ $categories->links() }}
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
