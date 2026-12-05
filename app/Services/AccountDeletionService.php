<?php

namespace App\Services;

use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountDeletionService
{
    // Xóa mềm: giữ lịch sử đăng ký, nhưng gỡ thông tin cá nhân
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {

            // Trả lại chỗ ở các sự kiện chưa kết thúc
            Registration::where('user_id', $user->id)
                ->where('status', 'registered')
                ->whereNull('checked_in_at')
                ->whereHas('event', fn ($q) => $q->where('ends_at', '>', now()))
                ->update([
                    'status' => 'cancelled',
                    'cancelled_at' => now(),
                ]);

            DB::table('password_reset_tokens')
                ->where('email', $user->email)
                ->delete();

            DB::table('sessions')->where('user_id', $user->id)->delete();

            // Đổi email để người dùng có thể đăng ký lại bằng email cũ
            $user->forceFill([
                'name' => 'Tài khoản đã xóa',
                'email' => "deleted-{$user->id}@deleted.invalid",
                'email_verified_at' => null,
                'password' => Str::random(40),
                'remember_token' => null,
                'google_id' => null,
            ])->save();

            $user->delete();

        }, 3);
    }
}
