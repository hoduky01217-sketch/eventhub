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
    public function redirect(Request $request): Response
    {
        $this->ensureConfigured();

        // Phiên đăng nhập gắn với tên máy chủ: nếu đang mở bằng địa chỉ khác
        // địa chỉ Google gọi về (vd localhost và 127.0.0.1) thì chuyển sang trước
        $origin = $this->callbackOrigin();

        if ($origin && $origin !== $request->getSchemeAndHttpHost()) {
            return redirect()->away($origin . route('google.redirect', absolute: false));
        }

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

    // Phần "http://máy-chủ:cổng" của địa chỉ callback đã cấu hình
    private function callbackOrigin(): ?string
    {
        $parts = parse_url((string) config('services.google.redirect'));

        if (empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        return $parts['scheme'] . '://' . $parts['host']
            . (isset($parts['port']) ? ':' . $parts['port'] : '');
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
