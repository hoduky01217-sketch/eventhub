<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'EventHub - ' . __('Khám phá sự kiện'))</title>

    <!-- Google Fonts: Manrope -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/scss/bootstrap-eventhub.scss', 'resources/js/bootstrap-ui.js'])
</head>

<body class="d-flex flex-column min-vh-100 bg-white text-dark">

    <!-- Bootstrap 5 Sticky Navbar -->
    <header class="print:hidden sticky-top bg-white border-bottom" style="z-index: 1030;">
        <nav class="navbar navbar-expand-lg py-2 py-lg-3">
            <div class="container">
                <!-- Brand -->
                <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-decoration-none me-3" href="{{ route('home') }}">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-primary text-white" style="width: 36px; height: 36px;">
                        <i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i>
                    </span>
                    <span class="fs-4 fw-bold text-primary">Event<span class="text-dark">Hub</span></span>
                </a>

                <!-- Desktop Capsule Search Bar -->
                <form method="GET"
                      action="{{ route('home') }}"
                      class="d-none d-lg-flex align-items-center flex-grow-1 eh-search-capsule p-1 ps-3 me-3"
                      style="max-width: 500px;">
                    <i class="bi bi-search text-secondary me-2" aria-hidden="true"></i>
                    <input type="text"
                           name="q"
                           value="{{ request('q') }}"
                           placeholder="{{ __('Tìm sự kiện, địa điểm...') }}"
                           class="form-control form-control-sm border-end pe-3"
                           aria-label="{{ __('Tìm kiếm') }}">

                    <div class="d-flex align-items-center ps-2 pe-2 flex-shrink-0">
                        <i class="bi bi-calendar3 text-secondary me-1 small" aria-hidden="true"></i>
                        <select name="period"
                                aria-label="Filter period"
                                class="form-select form-select-sm fw-semibold text-secondary"
                                style="width: auto; cursor: pointer;">
                            <option value="available" @selected(request('period', 'available') === 'available')>{{ __('Sắp / đang diễn ra') }}</option>
                            <option value="upcoming" @selected(request('period') === 'upcoming')>{{ __('Chưa bắt đầu') }}</option>
                            <option value="ended" @selected(request('period') === 'ended')>{{ __('Đã kết thúc') }}</option>
                            <option value="all" @selected(request('period') === 'all')>{{ __('Tất cả') }}</option>
                        </select>
                    </div>

                    <button type="submit"
                            class="btn btn-primary rounded-circle d-inline-flex align-items-center justify-content-center p-0 flex-shrink-0"
                            style="width: 36px; height: 36px;"
                            aria-label="{{ __('Tìm kiếm') }}">
                        <i class="bi bi-search" aria-hidden="true"></i>
                    </button>
                </form>

                <!-- Mobile Offcanvas Trigger -->
                <button class="navbar-toggler border-0 p-2"
                        type="button"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#mobileNavOffcanvas"
                        aria-controls="mobileNavOffcanvas"
                        aria-label="Menu">
                    <i class="bi bi-list fs-4" aria-hidden="true"></i>
                </button>

                <!-- Desktop Nav Links, Language Switcher & Auth -->
                <div class="collapse navbar-collapse flex-grow-0">
                    <ul class="navbar-nav align-items-lg-center gap-lg-3 mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link fw-semibold {{ request()->routeIs('home') ? 'text-primary' : 'text-dark' }}"
                               href="{{ route('home') }}">
                                {{ __('Khám phá') }}
                            </a>
                        </li>

                        @auth
                            @if(Auth::user()->role === 'user')
                                <li class="nav-item">
                                    <a class="nav-link fw-semibold {{ request()->routeIs('registrations.*') ? 'text-primary' : 'text-dark' }}"
                                       href="{{ route('registrations.index') }}">
                                        {{ __('Vé của tôi') }}
                                    </a>
                                </li>
                            @endif

                            @if(Auth::user()->role === 'staff')
                                <li class="nav-item">
                                    <a class="nav-link fw-semibold text-dark" href="{{ route('admin.checkin.index') }}">
                                        Check-in
                                    </a>
                                </li>
                            @endif

                            @if(Auth::user()->isAdmin())
                                <li class="nav-item">
                                    <a class="nav-link fw-semibold {{ request()->routeIs('admin.*') ? 'text-primary' : 'text-dark' }}"
                                       href="{{ route('admin.dashboard') }}">
                                        {{ __('Quản trị') }}
                                    </a>
                                </li>
                            @endif
                        @endauth

                        <!-- Language Switcher (VI | EN) -->
                        <li class="nav-item">
                            <div class="d-inline-flex align-items-center bg-light border rounded-pill p-1" role="group" aria-label="Language switcher">
                                <a href="{{ route('locale.switch', 'vi') }}"
                                   class="btn btn-sm rounded-pill py-0 px-2 fw-bold {{ app()->getLocale() === 'vi' ? 'btn-primary text-white' : 'text-secondary border-0' }}"
                                   style="font-size: 0.75rem;">
                                    VI
                                </a>
                                <a href="{{ route('locale.switch', 'en') }}"
                                   class="btn btn-sm rounded-pill py-0 px-2 fw-bold {{ app()->getLocale() === 'en' ? 'btn-primary text-white' : 'text-secondary border-0' }}"
                                   style="font-size: 0.75rem;">
                                    EN
                                </a>
                            </div>
                        </li>

                        @auth
                            <!-- User Dropdown -->
                            <li class="nav-item dropdown">
                                <button class="btn btn-light border rounded-pill d-inline-flex align-items-center gap-2 py-1 px-2 pe-3 dropdown-toggle"
                                        type="button"
                                        data-bs-toggle="dropdown"
                                        aria-expanded="false">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white fw-bold small"
                                          style="width: 28px; height: 28px;">
                                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                    </span>
                                    <span class="small fw-semibold text-truncate" style="max-width: 110px;">
                                        {{ Auth::user()->name }}
                                    </span>
                                </button>

                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border mt-2" style="min-width: 220px;">
                                    <li class="px-3 py-2 border-bottom">
                                        <div class="small text-secondary">{{ __('Tài khoản') }}</div>
                                        <div class="fw-bold text-dark text-truncate">{{ Auth::user()->name }}</div>
                                        <div class="small text-secondary text-truncate">{{ Auth::user()->email }}</div>
                                    </li>

                                    @if(Auth::user()->isAdmin())
                                        <li>
                                            <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route('admin.dashboard') }}">
                                                <i class="bi bi-speedometer2 text-secondary" aria-hidden="true"></i>
                                                <span>{{ __('Trang quản trị') }}</span>
                                            </a>
                                        </li>
                                    @else
                                        <li>
                                            <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route('registrations.index') }}">
                                                <i class="bi bi-ticket-detailed text-secondary" aria-hidden="true"></i>
                                                <span>{{ __('Vé của tôi') }}</span>
                                            </a>
                                        </li>
                                    @endif

                                    <li>
                                        <a class="dropdown-item py-2 d-flex align-items-center gap-2" href="{{ route('profile.edit') }}">
                                            <i class="bi bi-person-circle text-secondary" aria-hidden="true"></i>
                                            <span>{{ __('Hồ sơ tài khoản') }}</span>
                                        </a>
                                    </li>

                                    <li><hr class="dropdown-divider"></li>

                                    <li>
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit" class="dropdown-item py-2 text-danger d-flex align-items-center gap-2">
                                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                                                <span>{{ __('Đăng xuất') }}</span>
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </li>
                        @else
                            <li class="nav-item">
                                <a class="nav-link fw-semibold text-dark" href="{{ route('login') }}">
                                    {{ __('Đăng nhập') }}
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="btn btn-primary btn-sm px-3 py-2" href="{{ route('register') }}">
                                    {{ __('Đăng ký') }}
                                </a>
                            </li>
                        @endauth
                    </ul>
                </div>
            </div>
        </nav>
    </header>

    <!-- Mobile Offcanvas Menu -->
    <div class="offcanvas offcanvas-end print:hidden" tabindex="-1" id="mobileNavOffcanvas" aria-labelledby="mobileNavLabel">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2" id="mobileNavLabel">
                <i class="bi bi-ticket-perforated-fill text-primary" aria-hidden="true"></i>
                <span>EventHub</span>
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-3">
            <!-- Mobile Language Switcher -->
            <div class="d-flex align-items-center justify-content-between bg-light border rounded-3 p-2">
                <span class="small fw-semibold text-secondary">
                    <i class="bi bi-translate me-1" aria-hidden="true"></i>Language
                </span>
                <div class="btn-group btn-group-sm" role="group">
                    <a href="{{ route('locale.switch', 'vi') }}" class="btn {{ app()->getLocale() === 'vi' ? 'btn-primary' : 'btn-outline-secondary' }}">VI</a>
                    <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-outline-secondary' }}">EN</a>
                </div>
            </div>

            <form method="GET" action="{{ route('home') }}" class="d-flex gap-2">
                <input type="text"
                       name="q"
                       value="{{ request('q') }}"
                       placeholder="{{ __('Tìm sự kiện, địa điểm...') }}"
                       class="form-control">
                <button type="submit" class="btn btn-primary flex-shrink-0">{{ __('Tìm') }}</button>
            </form>

            <div class="list-group list-group-flush">
                <a href="{{ route('home') }}" class="list-group-item list-group-item-action fw-semibold {{ request()->routeIs('home') ? 'text-primary' : '' }}">
                    {{ __('Khám phá sự kiện') }}
                </a>

                @auth
                    @if(Auth::user()->role === 'user')
                        <a href="{{ route('registrations.index') }}" class="list-group-item list-group-item-action fw-semibold {{ request()->routeIs('registrations.*') ? 'text-primary' : '' }}">
                            {{ __('Vé của tôi') }}
                        </a>
                    @endif

                    @if(Auth::user()->role === 'staff')
                        <a href="{{ route('admin.checkin.index') }}" class="list-group-item list-group-item-action fw-semibold">
                            Check-in
                        </a>
                    @endif

                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="list-group-item list-group-item-action fw-semibold {{ request()->routeIs('admin.*') ? 'text-primary' : '' }}">
                            {{ __('Trang quản trị') }}
                        </a>
                    @endif

                    <a href="{{ route('profile.edit') }}" class="list-group-item list-group-item-action">
                        {{ __('Hồ sơ tài khoản') }} ({{ Auth::user()->name }})
                    </a>
                @endauth
            </div>

            <div class="mt-auto pt-3 border-top">
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger w-100">{{ __('Đăng xuất') }}</button>
                    </form>
                @else
                    <div class="d-grid gap-2">
                        <a href="{{ route('login') }}" class="btn btn-outline-dark">{{ __('Đăng nhập') }}</a>
                        <a href="{{ route('register') }}" class="btn btn-primary">{{ __('Đăng ký tài khoản') }}</a>
                    </div>
                @endauth
            </div>
        </div>
    </div>

    <!-- Global Flash Alerts -->
    <div class="container">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mt-3 d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mt-3 d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
    </div>

    <!-- Main Content -->
    <main class="flex-grow-1">
        @yield('content')
    </main>

    <!-- Bootstrap Footer -->
    <footer class="print:hidden mt-5 bg-dark text-light py-5 border-top">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-6">
                    <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none text-white mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-primary text-white" style="width: 32px; height: 32px;">
                            <i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i>
                        </span>
                        <span class="fs-5 fw-bold">EventHub</span>
                    </a>
                    <p class="text-secondary small mb-0" style="max-width: 420px;">
                        {{ __('Nền tảng đặt vé sự kiện, hội thảo, workshop và lễ hội âm nhạc. Thanh toán trực tuyến qua VNPay và check-in bằng mã QR.') }}
                    </p>
                </div>

                <div class="col-6 col-md-3">
                    <h6 class="text-uppercase small fw-bold text-secondary mb-3">{{ __('Khám phá') }}</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 small mb-0">
                        <li><a href="{{ route('home') }}" class="link-light link-opacity-75 link-opacity-100-hover text-decoration-none">{{ __('Tất cả sự kiện') }}</a></li>
                        <li><a href="{{ route('home', ['period' => 'upcoming']) }}" class="link-light link-opacity-75 link-opacity-100-hover text-decoration-none">{{ __('Sự kiện sắp tới') }}</a></li>
                        <li><a href="{{ route('home', ['period' => 'available']) }}" class="link-light link-opacity-75 link-opacity-100-hover text-decoration-none">{{ __('Đang mở đăng ký') }}</a></li>
                    </ul>
                </div>

                <div class="col-6 col-md-3">
                    <h6 class="text-uppercase small fw-bold text-secondary mb-3">{{ __('Tài khoản') }}</h6>
                    <ul class="list-unstyled d-flex flex-column gap-2 small mb-0">
                        @auth
                            <li><a href="{{ route('registrations.index') }}" class="link-light link-opacity-75 link-opacity-100-hover text-decoration-none">{{ __('Vé của tôi') }}</a></li>
                            <li><a href="{{ route('profile.edit') }}" class="link-light link-opacity-75 link-opacity-100-hover text-decoration-none">{{ __('Hồ sơ cá nhân') }}</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="link-light link-opacity-75 link-opacity-100-hover text-decoration-none">{{ __('Đăng nhập') }}</a></li>
                            <li><a href="{{ route('register') }}" class="link-light link-opacity-75 link-opacity-100-hover text-decoration-none">{{ __('Đăng ký tài khoản') }}</a></li>
                        @endauth
                    </ul>
                </div>
            </div>

            <div class="mt-4 pt-4 border-top border-secondary border-opacity-25 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-secondary">
                <span>&copy; {{ date('Y') }} EventHub.</span>
                <span>{{ __('Thanh toán VNPay & Vé điện tử QR') }}</span>
            </div>
        </div>
    </footer>

</body>
</html>
