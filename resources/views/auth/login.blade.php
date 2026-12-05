<x-guest-layout>

    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">{{ __('Đăng nhập') }}</h1>
        <p class="small text-secondary mb-0">
            {{ __('Nhập email và mật khẩu để truy cập vé sự kiện của bạn.') }}
        </p>
    </div>

    @if(session('status'))
        <div class="alert alert-success small mb-3">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email -->
        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">{{ __('Địa chỉ email') }}</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-envelope text-secondary" aria-hidden="true"></i></span>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       autocomplete="username"
                       placeholder="ten@domain.com"
                       class="form-control @error('email') is-invalid @enderror">
            </div>
            @error('email')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <!-- Password -->
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label small fw-semibold mb-0">{{ __('Mật khẩu') }}</label>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="small text-decoration-none fw-semibold text-primary">
                        {{ __('Quên mật khẩu?') }}
                    </a>
                @endif
            </div>

            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary" aria-hidden="true"></i></span>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="{{ __('Nhập mật khẩu') }}"
                       class="form-control @error('password') is-invalid @enderror">
                <button type="button"
                        data-password-toggle="password"
                        aria-label="Toggle password"
                        class="btn btn-outline-secondary border-start-0">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
            @error('password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <!-- Remember Me -->
        <div class="form-check mb-3">
            <input id="remember_me" type="checkbox" name="remember" class="form-check-input">
            <label for="remember_me" class="form-check-label small text-secondary">
                {{ __('Ghi nhớ đăng nhập') }}
            </label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            {{ __('Đăng nhập') }}
        </button>

        @include('components.google-login')

        <div class="text-center pt-4 mt-4 border-top small text-secondary">
            {{ __('Bạn chưa có tài khoản?') }}
            <a href="{{ route('register') }}" class="fw-bold text-primary text-decoration-none ms-1">
                {{ __('Đăng ký ngay') }}
            </a>
        </div>
    </form>

</x-guest-layout>
