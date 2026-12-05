<x-guest-layout>

    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">{{ __('Đăng ký tài khoản') }}</h1>
        <p class="small text-secondary mb-0">
            {{ __('Tạo tài khoản để đặt vé và lưu mã QR tham dự sự kiện.') }}
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div class="mb-3">
            <label for="name" class="form-label small fw-semibold">{{ __('Họ và tên') }}</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-person text-secondary" aria-hidden="true"></i></span>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       placeholder="Nguyễn Văn An"
                       class="form-control @error('name') is-invalid @enderror">
            </div>
            @error('name')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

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
            <label for="password" class="form-label small fw-semibold">{{ __('Mật khẩu') }}</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary" aria-hidden="true"></i></span>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="new-password"
                       placeholder="{{ __('Tối thiểu 8 ký tự') }}"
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

        <!-- Confirm Password -->
        <div class="mb-3">
            <label for="password_confirmation" class="form-label small fw-semibold">{{ __('Xác nhận mật khẩu') }}</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary" aria-hidden="true"></i></span>
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       placeholder="{{ __('Nhập lại mật khẩu') }}"
                       class="form-control @error('password_confirmation') is-invalid @enderror">
                <button type="button"
                        data-password-toggle="password_confirmation"
                        aria-label="Toggle password"
                        class="btn btn-outline-secondary border-start-0">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
            @error('password_confirmation')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            {{ __('Tạo tài khoản') }}
        </button>

        @include('components.google-login')

        <div class="text-center pt-4 mt-4 border-top small text-secondary">
            {{ __('Bạn đã có tài khoản?') }}
            <a href="{{ route('login') }}" class="fw-bold text-primary text-decoration-none ms-1">
                {{ __('Đăng nhập ngay') }}
            </a>
        </div>
    </form>

</x-guest-layout>
