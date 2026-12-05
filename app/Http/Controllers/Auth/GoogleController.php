<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\GoogleAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class GoogleController extends Controller
{
    // Chuyển người dùng sang trang đăng nhập của Google
    public function redirect(): Response
    {
        $this->ensureConfigured();

        return Socialite::driver('google')->redirect();
    }

    // Google gọi lại sau khi người dùng đồng ý
    public function callback(
        Request $request,
        GoogleAuthService $service
    ): RedirectResponse {
        $this->ensureConfigured();

        if ($request->filled('error')) {
            return $this->backToLogin('Bạn đã hủy đăng nhập bằng Google.');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return $this->backToLogin('Không đăng nhập được bằng Google. Vui lòng thử lại.');
        }

        $user = $service->resolveUser($google);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function ensureConfigured(): void
    {
        abort_unless(
            config('services.google.client_id') &&
            config('services.google.client_secret'),
            404
        );
    }

    private function backToLogin(string $message): RedirectResponse
    {
        return redirect()
            ->route('login')
            ->withErrors(['google' => $message]);
    }
}
