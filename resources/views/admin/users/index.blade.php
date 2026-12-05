<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-800">
            Quản lý người dùng
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="bg-white rounded-2xl border shadow-sm p-6">

                <h3 class="text-lg font-bold mb-5">Quản lý người dùng</h3>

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

                <form method="GET" class="flex flex-wrap gap-3 mb-6">
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="Tìm tên hoặc email..."
                           class="rounded-lg border-slate-300 text-sm">

                    <select name="role" class="rounded-lg border-slate-300 text-sm">
                        <option value="">Tất cả vai trò</option>
                        @foreach(\App\Models\User::ROLES as $value => $label)
                            <option value="{{ $value }}" @selected(request('role') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>

                    <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm">
                        Lọc
                    </button>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="p-3 text-left">Người dùng</th>
                                <th class="p-3 text-left">Vé đang có</th>
                                <th class="p-3 text-left">Vai trò</th>
                                <th class="p-3 text-left">Trạng thái</th>
                                <th class="p-3 text-left">Thao tác</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse($users as $user)
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3">
                                        <p class="font-semibold">{{ $user->name }}</p>
                                        <p class="text-xs text-slate-500">{{ $user->email }}</p>
                                    </td>

                                    <td class="p-3">{{ $user->active_registrations_count }}</td>

                                    <td class="p-3">
                                        @if(Auth::user()->is($user))
                                            {{ $user->roleLabel() }} <span class="text-slate-400">(bạn)</span>
                                        @else
                                            <form method="POST"
                                                  action="{{ route('admin.users.role', $user) }}"
                                                  class="flex gap-2">
                                                @csrf
                                                @method('PATCH')
                                                <select name="role" class="rounded-lg border-slate-300 text-sm">
                                                    @foreach(\App\Models\User::ROLES as $value => $label)
                                                        <option value="{{ $value }}" @selected($user->role === $value)>
                                                            {{ $label }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="text-blue-600 hover:underline">
                                                    Lưu
                                                </button>
                                            </form>
                                        @endif
                                    </td>

                                    <td class="p-3">
                                        @if($user->isBlocked())
                                            <span class="text-rose-600">Đã khóa</span>
                                        @else
                                            <span class="text-emerald-600">Hoạt động</span>
                                        @endif
                                    </td>

                                    <td class="p-3">
                                        @unless(Auth::user()->is($user))
                                            <form method="POST"
                                                  action="{{ route('admin.users.block', $user) }}"
                                                  onsubmit="return confirm('{{ $user->isBlocked() ? 'Mở khóa tài khoản này?' : 'Khóa tài khoản này? Người dùng sẽ bị đăng xuất.' }}')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="{{ $user->isBlocked() ? 'text-blue-600' : 'text-rose-600' }} hover:underline">
                                                    {{ $user->isBlocked() ? 'Mở khóa' : 'Khóa' }}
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
