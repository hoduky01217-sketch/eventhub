<x-guest-layout>

    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Đặt lại mật khẩu</h1>
        <p class="small text-secondary mb-0">
            Nhập mật khẩu mới cho tài khoản EventHub của bạn.
        </p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Địa chỉ email</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-envelope text-secondary" aria-hidden="true"></i></span>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email', $request->email) }}"
                       required
                       autofocus
                       autocomplete="username"
                       class="form-control @error('email') is-invalid @enderror">
            </div>
            @error('email')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Mật khẩu mới</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary" aria-hidden="true"></i></span>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="new-password"
                       placeholder="Tối thiểu 8 ký tự"
                       class="form-control @error('password') is-invalid @enderror">
                <button type="button"
                        data-password-toggle="password"
                        aria-label="Hiện mật khẩu"
                        class="btn btn-outline-secondary border-start-0">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
            @error('password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password_confirmation" class="form-label small fw-semibold">Xác nhận mật khẩu mới</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary" aria-hidden="true"></i></span>
                <input id="password_confirmation"
                       type="password"
                       name="password_confirmation"
                       required
                       autocomplete="new-password"
                       placeholder="Nhập lại mật khẩu"
                       class="form-control @error('password_confirmation') is-invalid @enderror">
                <button type="button"
                        data-password-toggle="password_confirmation"
                        aria-label="Hiện mật khẩu"
                        class="btn btn-outline-secondary border-start-0">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
            @error('password_confirmation')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            Lưu mật khẩu mới
        </button>
    </form>

</x-guest-layout>
