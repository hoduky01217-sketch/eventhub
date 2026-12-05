<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

// Tạo hoặc đặt lại tài khoản quản trị theo ADMIN_* trong .env
// Chạy: php artisan db:seed --class=AdminSeeder
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = mb_strtolower(trim((string) config('eventhub.admin.email')));
        $password = (string) config('eventhub.admin.password');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 8) {
            throw new RuntimeException(
                'Hãy khai báo ADMIN_EMAIL và ADMIN_PASSWORD (từ 8 ký tự) trong file .env.'
            );
        }

        $admin = User::where('email', $email)->first() ?? new User();

        $admin->forceFill([
            'email' => $email,
            'name' => config('eventhub.admin.name'),
            'password' => $password,
            'role' => 'admin',
            'email_verified_at' => $admin->email_verified_at ?? now(),
            'blocked_at' => null,
        ])->save();

        $this->command?->info("Tài khoản quản trị: {$email} (mật khẩu theo ADMIN_PASSWORD trong .env)");
    }
}
