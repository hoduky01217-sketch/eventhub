<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-slate-900">
            Quản lý người dùng
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-6">

                <div class="mb-5">
                    <h3 class="text-lg font-bold text-slate-900">Danh sách tài khoản</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Phân quyền vai trò và kiểm soát trạng thái truy cập</p>
                </div>

                @if(session('success'))
                    <div class="flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl mb-4 text-sm">
                        <i class="bi bi-check-circle-fill text-emerald-600" aria-hidden="true"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="bg-rose-50 border border-rose-200 text-rose-800 p-3 rounded-xl mb-4 text-sm space-y-1">
                        @foreach($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="GET" class="flex flex-wrap gap-3 mb-6">
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Tìm tên hoặc email..."
                           class="rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">

                    <select name="role" class="rounded-xl border-slate-300 text-sm focus:border-[#D1410C] focus:ring-[#D1410C]">
                        <option value="">Tất cả vai trò</option>
                        @foreach(\App\Models\User::ROLES as $value => $label)
                            <option value="{{ $value }}" @selected(request('role') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit"
                            class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 rounded-xl text-sm font-semibold transition cursor-pointer">
                        <i class="bi bi-funnel" aria-hidden="true"></i>
                        <span>Lọc</span>
                    </button>
                </form>

                <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3.5 text-left">Người dùng</th>
                                <th class="px-4 py-3.5 text-left">Vé đang có</th>
                                <th class="px-4 py-3.5 text-left">Vai trò</th>
                                <th class="px-4 py-3.5 text-left">Trạng thái</th>
                                <th class="px-4 py-3.5 text-right">Thao tác</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse($users as $user)
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-4 py-3.5">
                                        <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $user->email }}</p>
                                    </td>

                                    <td class="px-4 py-3.5">
                                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                                            <i class="bi bi-ticket-perforated text-slate-400" aria-hidden="true"></i>
                                            {{ $user->active_registrations_count }}
                                        </span>
                                    </td>

                                    <td class="px-4 py-3.5">
                                        @if(Auth::user()->is($user))
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-orange-50 text-[#D1410C] border border-orange-200">
                                                {{ $user->roleLabel() }} (bạn)
                                            </span>
                                        @else
                                            <form method="POST"
                                                  action="{{ route('admin.users.role', $user) }}"
                                                  class="inline-flex items-center gap-1.5">
                                                @csrf
                                                @method('PATCH')
                                                <select name="role" class="rounded-lg border-slate-300 text-xs py-1.5 focus:border-[#D1410C] focus:ring-[#D1410C]">
                                                    @foreach(\App\Models\User::ROLES as $value => $label)
                                                        <option value="{{ $value }}" @selected($user->role === $value)>
                                                            {{ $label }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button type="submit"
                                                        title="Lưu vai trò"
                                                        aria-label="Lưu vai trò"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-orange-50 hover:text-[#D1410C] hover:border-orange-200 transition cursor-pointer">
                                                    <i class="bi bi-check2" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap">
                                        @if($user->isBlocked())
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                Đã khóa
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Hoạt động
                                            </span>
                                        @endif
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                        @unless(Auth::user()->is($user))
                                            <form method="POST"
                                                  action="{{ route('admin.users.block', $user) }}"
                                                  class="inline-block"
                                                  onsubmit="return confirm('{{ $user->isBlocked() ? 'Mở khóa tài khoản này?' : 'Khóa tài khoản này? Người dùng sẽ bị đăng xuất.' }}')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        title="{{ $user->isBlocked() ? 'Mở khóa tài khoản' : 'Khóa tài khoản' }}"
                                                        aria-label="{{ $user->isBlocked() ? 'Mở khóa tài khoản' : 'Khóa tài khoản' }}"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white {{ $user->isBlocked() ? 'text-emerald-600 hover:bg-emerald-50 hover:border-emerald-200' : 'text-rose-600 hover:bg-rose-50 hover:border-rose-200' }} transition cursor-pointer">
                                                    <i class="bi {{ $user->isBlocked() ? 'bi-unlock' : 'bi-lock' }}" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-slate-400">—</span>
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-slate-500">
                                        Không tìm thấy người dùng.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-6">{{ $users->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
