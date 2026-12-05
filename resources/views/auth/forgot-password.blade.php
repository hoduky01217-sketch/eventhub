<x-guest-layout>

    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Quên mật khẩu</h1>
        <p class="small text-secondary mb-0">
            Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu mới.
        </p>
    </div>

    @if(session('status'))
        <div class="alert alert-success small mb-3">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Địa chỉ email đã đăng ký</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-envelope text-secondary" aria-hidden="true"></i></span>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autofocus
                       placeholder="ten@domain.com"
                       class="form-control @error('email') is-invalid @enderror">
            </div>
            @error('email')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2">
            Gửi liên kết đặt lại mật khẩu
        </button>

        <div class="text-center pt-4 mt-4 border-top small">
            <a href="{{ route('login') }}" class="text-decoration-none fw-semibold text-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Quay lại đăng nhập
            </a>
        </div>
    </form>

</x-guest-layout>
