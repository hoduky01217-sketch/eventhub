<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-slate-900">
            {{ $category->exists ? 'Sửa chuyên mục' : 'Thêm chuyên mục' }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6">
            <div class="bg-white border border-slate-200/80 shadow-xs rounded-2xl p-6 sm:p-8">

                <div class="mb-6">
                    <h3 class="text-lg font-bold text-slate-900">
                        {{ $category->exists ? 'Cập nhật chuyên mục' : 'Tạo chuyên mục mới' }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Có thể nhập thêm tên tiếng Anh để hiển thị khi người dùng chuyển sang ngôn ngữ EN (nếu bỏ trống sẽ tự lấy tên tiếng Việt).
                    </p>
                </div>

                <form method="POST"
                      action="{{ $category->exists
                          ? route('admin.categories.update', $category)
                          : route('admin.categories.store') }}"
                      class="space-y-5">

                    @csrf

                    @if($category->exists)
                        @method('PUT')
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-sm font-semibold text-slate-800 mb-1.5">
                                Tên chuyên mục (Tiếng Việt) <span class="text-rose-600">*</span>
                            </label>

                            <input id="name"
                                   type="text"
                                   name="name"
                                   required
                                   value="{{ old('name', $category->name) }}"
                                   placeholder="Ví dụ: Âm nhạc"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">

                            @error('name')
                                <p class="text-rose-600 text-xs mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="name_en" class="block text-sm font-semibold text-slate-800 mb-1.5">
                                Tên chuyên mục (Tiếng Anh)
                                <span class="text-xs font-normal text-slate-400">(không bắt buộc)</span>
                            </label>

                            <input id="name_en"
                                   type="text"
                                   name="name_en"
                                   value="{{ old('name_en', $category->name_en) }}"
                                   placeholder="Ví dụ: Music (trống sẽ lấy tiếng Việt)"
                                   class="w-full rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">

                            @error('name_en')
                                <p class="text-rose-600 text-xs mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="description" class="block text-sm font-semibold text-slate-800 mb-1.5">
                            Mô tả
                        </label>

                        <textarea id="description"
                                  name="description"
                                  rows="4"
                                  placeholder="Mô tả ngắn về chuyên mục..."
                                  class="w-full rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">{{ old('description', $category->description) }}</textarea>

                        @error('description')
                            <p class="text-rose-600 text-xs mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="is_active" class="block text-sm font-semibold text-slate-800 mb-1.5">
                            Trạng thái
                        </label>

                        <select id="is_active"
                                name="is_active"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">
                            <option value="1" @selected(old('is_active', (int)$category->is_active) == 1)>
                                Hoạt động
                            </option>
                            <option value="0" @selected(old('is_active', (int)$category->is_active) == 0)>
                                Ẩn
                            </option>
                        </select>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit"
                                class="inline-flex items-center gap-2 bg-[#D1410C] hover:bg-orange-700 text-white text-sm font-semibold px-5 py-2.5 rounded-xl transition cursor-pointer">
                            <i class="bi bi-check2-circle" aria-hidden="true"></i>
                            <span>{{ $category->exists ? 'Cập nhật' : 'Lưu chuyên mục' }}</span>
                        </button>

                        <a href="{{ route('admin.categories.index') }}"
                           class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold px-5 py-2.5 rounded-xl transition">
                            <i class="bi bi-arrow-left" aria-hidden="true"></i>
                            <span>Quay lại</span>
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
