<x-guest-layout>

    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Xác nhận mật khẩu</h1>
        <p class="small text-secondary mb-0">
            Đây là khu vực bảo mật. Vui lòng nhập lại mật khẩu của bạn để tiếp tục.
        </p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Mật khẩu</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock text-secondary" aria-hidden="true"></i></span>
                <input id="password"
                       type="password"
                       name="password"
                       required
                       autocomplete="current-password"
                       placeholder="Nhập mật khẩu"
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

        <button type="submit" class="btn btn-primary w-100 py-2">
            Xác nhận
        </button>
    </form>

</x-guest-layout>
