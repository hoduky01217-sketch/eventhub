<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as GoogleUser;

class GoogleAuthService
{
    // Tìm, liên kết hoặc tạo tài khoản khách từ thông tin Google
    public function resolveUser(GoogleUser $google): User
    {
        $email = Str::lower((string) $google->getEmail());
        $verified = filter_var(
            $google->getRaw()['email_verified'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if ($email === '' || !$verified) {
            $this->fail('Google chưa xác thực địa chỉ email này.');
        }

        return DB::transaction(function () use ($google, $email) {

            $user = User::where('google_id', $google->getId())->first();

            if ($user) {
                $this->ensureCustomer($user);

                return $user;
            }

            $user = User::where('email', $email)->lockForUpdate()->first();

            if (!$user) {
                return $this->createCustomer($google, $email);
            }

            $this->ensureCustomer($user);

            if ($user->google_id !== null) {
                $this->fail('Email này đã liên kết với một tài khoản Google khác.');
            }

            // Email chưa xác thực: có thể người khác đã đăng ký trước bằng
            // email này, nên vô hiệu mật khẩu và các phiên đăng nhập cũ
            if (!$user->hasVerifiedEmail()) {
                $user->forceFill([
                    'password' => Str::random(40),
                    'remember_token' => null,
                    'email_verified_at' => now(),
                ]);

                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $user->forceFill(['google_id' => $google->getId()])->save();

            return $user;

        }, 3);
    }

    private function createCustomer(GoogleUser $google, string $email): User
    {
        $user = new User();

        $user->forceFill([
            'name' => Str::limit($google->getName() ?: Str::before($email, '@'), 250, ''),
            'email' => $email,
            // Mật khẩu ngẫu nhiên; muốn đặt thì dùng "Quên mật khẩu"
            'password' => Str::random(40),
            'google_id' => $google->getId(),
            'email_verified_at' => now(),
            'role' => 'user',
        ])->save();

        return $user;
    }

    // Đăng nhập Google chỉ dành cho khách
    private function ensureCustomer(User $user): void
    {
        if ($user->isBlocked()) {
            $this->fail('Tài khoản của bạn đã bị khóa.');
        }

        if ($user->role !== 'user') {
            $this->fail('Tài khoản này vui lòng đăng nhập bằng email và mật khẩu.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['google' => $message]);
    }
}
