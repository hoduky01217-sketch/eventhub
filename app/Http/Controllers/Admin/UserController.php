<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $keyword = trim((string) $request->query('q'));
        $role = $request->query('role');

        $users = User::query()
            ->when($keyword !== '', fn ($query) => $query->where(
                fn ($q) => $q
                    ->where('name', 'like', "%{$keyword}%")
                    ->orWhere('email', 'like', "%{$keyword}%")
            ))
            ->when(
                array_key_exists((string) $role, User::ROLES),
                fn ($query) => $query->where('role', $role)
            )
            ->withCount([
                'registrations as active_registrations_count' =>
                    fn ($q) => $q->where('status', 'registered'),
            ])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    // Đổi vai trò
    public function updateRole(Request $request, User $user)
    {
        $this->ensureNotSelf($request, $user);

        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ]);

        // Admin và nhân viên không dùng được vé, nên phải xử lý vé trước
        if ($user->role === 'user' &&
            $data['role'] !== 'user' &&
            $user->registrations()
                ->whereIn('status', ['registered', 'pending_payment', 'waitlisted'])
                ->whereHas('event', fn ($q) => $q
                    ->where('ends_at', '>', now())
                    ->where('status', '!=', 'cancelled'))
                ->exists()) {
            throw ValidationException::withMessages([
                'role' => 'Người này còn vé của sự kiện chưa kết thúc. Hãy hủy vé trước khi đổi vai trò.',
            ]);
        }

        $user->forceFill(['role' => $data['role']])->save();

        return back()->with('success', 'Đã đổi vai trò của ' . $user->name . '.');
    }

    // Khóa hoặc mở khóa tài khoản
    public function toggleBlock(Request $request, User $user)
    {
        $this->ensureNotSelf($request, $user);

        $blocking = !$user->isBlocked();

        $user->forceFill([
            'blocked_at' => $blocking ? now() : null,
            'remember_token' => null,
        ])->save();

        if ($blocking) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        return back()->with(
            'success',
            ($blocking ? 'Đã khóa ' : 'Đã mở khóa ') . $user->name . '.'
        );
    }

    // Không tự đổi quyền hay tự khóa, nhờ vậy luôn còn ít nhất một Admin
    private function ensureNotSelf(Request $request, User $user): void
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages([
                'role' => 'Bạn không thể tự thay đổi tài khoản của chính mình.',
            ]);
        }
    }
}
