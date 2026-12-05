<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'EventHub') }} - {{ __('Tài khoản') }}</title>

    <!-- Google Fonts: Manrope -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/scss/bootstrap-eventhub.scss', 'resources/js/bootstrap-ui.js'])
</head>

<body class="eh-auth-shell d-flex align-items-center py-4 py-sm-5">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-9">
                <div class="bg-white border rounded-4 overflow-hidden shadow-sm">
                    <div class="row g-0">

                        <!-- Left Poster Panel -->
                        <div class="col-lg-5 d-none d-lg-flex flex-column justify-content-between p-4 p-xl-5 eh-auth-poster">
                            <div>
                                <div class="d-flex align-items-center justify-content-between pb-4 border-bottom border-secondary border-opacity-25">
                                    <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none text-white">
                                        <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-primary text-white" style="width: 34px; height: 34px;">
                                            <i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i>
                                        </span>
                                        <span class="fs-5 fw-bold">EventHub</span>
                                    </a>
                                    <span class="small text-secondary fw-semibold">BOX OFFICE</span>
                                </div>

                                <h2 class="h4 fw-bold text-white mt-4 mb-3">
                                    {{ app()->getLocale() === 'en' ? 'Your event pass, ready in seconds.' : 'Vé sự kiện trên tay, sẵn sàng tham dự.' }}
                                </h2>
                                <p class="small text-secondary lh-base mb-4">
                                    {{ __('Nền tảng đặt vé sự kiện, hội thảo, workshop và lễ hội âm nhạc. Thanh toán trực tuyến qua VNPay và check-in bằng mã QR.') }}
                                </p>

                                <ul class="list-unstyled border-top border-secondary border-opacity-25 pt-3 d-flex flex-column gap-2 small">
                                    <li class="d-flex justify-content-between">
                                        <span class="text-light">{{ app()->getLocale() === 'en' ? 'Concerts & Festivals' : 'Âm nhạc & Lễ hội' }}</span>
                                        <span class="text-primary fw-semibold">Live</span>
                                    </li>
                                    <li class="d-flex justify-content-between">
                                        <span class="text-light">{{ app()->getLocale() === 'en' ? 'Conferences & Workshops' : 'Hội thảo & Workshop' }}</span>
                                        <span class="text-secondary">QR Pass</span>
                                    </li>
                                    <li class="d-flex justify-content-between">
                                        <span class="text-light">{{ app()->getLocale() === 'en' ? 'Instant Checkout' : 'Thanh toán trực tuyến' }}</span>
                                        <span class="text-secondary">VNPay</span>
                                    </li>
                                </ul>
                            </div>

                            <div class="pt-4 border-top border-secondary border-opacity-25 d-flex justify-content-between small text-secondary">
                                <span>ADMIT ONE</span>
                                <span>&copy; {{ date('Y') }} EventHub</span>
                            </div>
                        </div>

                        <!-- Right Form Panel -->
                        <div class="col-lg-7 p-4 p-sm-5 d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-4">
                                <a href="{{ route('home') }}" class="d-inline-flex d-lg-none align-items-center gap-2 text-decoration-none">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-primary text-white" style="width: 32px; height: 32px;">
                                        <i class="bi bi-ticket-perforated-fill" aria-hidden="true"></i>
                                    </span>
                                    <span class="fs-5 fw-bold text-dark">EventHub</span>
                                </a>
                                <div class="d-none d-lg-block"></div>

                                <div class="d-flex align-items-center gap-2">
                                    <!-- Language Switcher -->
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

                                    <a href="{{ route('home') }}" class="btn btn-light btn-sm border fw-semibold d-inline-flex align-items-center gap-1">
                                        <i class="bi bi-arrow-left" aria-hidden="true"></i>
                                        <span>{{ __('Trang sự kiện') }}</span>
                                    </a>
                                </div>
                            </div>

                            <div class="my-auto">
                                {{ $slot }}
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
