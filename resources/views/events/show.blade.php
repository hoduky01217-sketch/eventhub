@extends('layouts.public')

@section('title', $event->title . ' - EventHub')

@section('content')

@php
    $isEnded = now()->greaterThan($event->ends_at);
    $isStarted = now()->greaterThanOrEqualTo($event->starts_at);
    $fillPercent = $event->capacity > 0 ? min(100, round(($event->registered_count / $event->capacity) * 100)) : 0;
@endphp

<div class="container py-4 py-lg-5">

    <!-- Breadcrumb & Back Link -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <a href="{{ route('home') }}" class="btn btn-light btn-sm border fw-semibold d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>{{ __('Quay lại danh sách') }}</span>
        </a>

        <nav aria-label="breadcrumb" class="d-none d-sm-block">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">{{ __('Trang chủ') }}</a></li>
                <li class="breadcrumb-item">{{ $event->category->displayName() }}</li>
                <li class="breadcrumb-item active text-truncate" style="max-width: 240px;" aria-current="page">{{ $event->title }}</li>
            </ol>
        </nav>
    </div>

    <!-- Main 2-Column Layout -->
    <div class="row g-4 align-items-start">

        <!-- Left Column: Cover, Details, Reviews -->
        <div class="col-lg-8">

            <!-- Cover Image -->
            <div class="position-relative rounded-3 overflow-hidden border bg-dark mb-4" style="aspect-ratio: 16 / 9;">
                @if($event->cover_image)
                    <img src="{{ asset('storage/' . $event->cover_image) }}"
                         alt="{{ $event->title }}"
                         class="w-100 h-100 object-fit-cover">
                @else
                    <div class="w-100 h-100 p-4 p-sm-5 d-flex flex-column justify-content-between text-white" style="background-color: #1a1d20;">
                        <div class="d-flex justify-content-between small opacity-75 fw-semibold">
                            <span>{{ mb_strtoupper($event->category->displayName()) }}</span>
                            <span>{{ $event->starts_at->format('H:i') }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-end">
                            <span class="display-4 fw-bold lh-1">{{ $event->starts_at->format('d/m') }}</span>
                            <i class="bi bi-ticket-perforated fs-1 text-primary" aria-hidden="true"></i>
                        </div>
                    </div>
                @endif

                <span class="position-absolute top-0 start-0 m-3 badge bg-white text-dark border px-3 py-2 fw-semibold">
                    <i class="bi bi-tag text-primary me-1" aria-hidden="true"></i>
                    {{ $event->category->displayName() }}
                </span>
            </div>

            <!-- Title & Info Grid -->
            <div class="bg-white rounded-3 border p-4 p-sm-5">
                <h1 class="h2 fw-bold text-dark mb-4">{{ $event->title }}</h1>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-light border d-flex align-items-start gap-3 h-100">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-white border text-primary flex-shrink-0" style="width: 40px; height: 40px;">
                                <i class="bi bi-calendar-event" aria-hidden="true"></i>
                            </span>
                            <div>
                                <div class="small text-secondary fw-semibold">{{ __('Thời gian bắt đầu') }}</div>
                                <div class="small fw-bold text-dark mt-1">
                                    {{ $event->starts_at->format('d/m/Y') }} - {{ $event->starts_at->format('H:i') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-light border d-flex align-items-start gap-3 h-100">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-white border text-primary flex-shrink-0" style="width: 40px; height: 40px;">
                                <i class="bi bi-clock" aria-hidden="true"></i>
                            </span>
                            <div>
                                <div class="small text-secondary fw-semibold">{{ __('Thời gian kết thúc') }}</div>
                                <div class="small fw-bold text-dark mt-1">
                                    {{ $event->ends_at->format('d/m/Y') }} - {{ $event->ends_at->format('H:i') }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-light border d-flex align-items-start gap-3 h-100">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-white border text-primary flex-shrink-0" style="width: 40px; height: 40px;">
                                <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="small text-secondary fw-semibold">{{ __('Địa điểm tổ chức') }}</div>
                                <div class="small fw-bold text-dark mt-1 text-break">{{ $event->location }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="col-sm-6">
                        <div class="p-3 rounded-3 bg-light border d-flex align-items-start gap-3 h-100">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-white border text-primary flex-shrink-0" style="width: 40px; height: 40px;">
                                <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                            </span>
                            <div>
                                <div class="small text-secondary fw-semibold">{{ __('Hạn chót đăng ký') }}</div>
                                <div class="small fw-bold text-dark mt-1">{{ $event->registration_deadline->format('d/m/Y H:i') }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-top">
                    <h2 class="h5 fw-bold mb-3">{{ __('Giới thiệu sự kiện') }}</h2>
                    <div class="text-secondary lh-lg" style="white-space: pre-line;">{{ $event->description }}</div>
                </div>
            </div>

            <!-- Reviews Partial -->
            @include('events.partials.reviews')

        </div>

        <!-- Right Column: Ticket & Registration Box -->
        <div class="col-lg-4">
            <div class="bg-white rounded-3 border p-4 sticky-lg-top" style="top: 96px; z-index: 10;">
                <div class="pb-3 mb-3 border-bottom">
                    <span class="small fw-bold text-primary text-uppercase">{{ __('Thông tin vé') }}</span>
                    <div class="d-flex align-items-baseline justify-content-between mt-1">
                        <h3 class="h4 fw-bold mb-0">{{ $event->priceLabel() }}</h3>
                        <span class="small text-secondary">{{ $event->registered_count }}/{{ $event->capacity }} {{ __('chỗ') }}</span>
                    </div>
                </div>

                <!-- Capacity Meter -->
                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="progress mb-2" style="height: 8px;">
                        <div class="progress-bar {{ $fillPercent >= 90 ? 'bg-danger' : ($fillPercent >= 60 ? 'bg-warning' : 'bg-primary') }}"
                             role="progressbar"
                             style="width: {{ $fillPercent }}%;"
                             aria-valuenow="{{ $fillPercent }}"
                             aria-valuemin="0"
                             aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between small">
                        <span class="text-secondary">Đã đặt: {{ $fillPercent }}%</span>
                        <span class="fw-bold {{ $remaining > 0 ? 'text-success' : 'text-danger' }}">
                            {{ $remaining > 0 ? 'Còn ' . $remaining . ' chỗ trống' : 'Hết chỗ trống' }}
                        </span>
                    </div>
                </div>

                @if($errors->any())
                    <div class="alert alert-danger small mb-3">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="d-grid gap-2">
                    @guest
                        <div class="p-3 rounded-3 bg-light border small text-secondary mb-1">
                            <div class="fw-bold text-dark mb-1">{{ __('Bạn chưa đăng nhập') }}</div>
                            {{ __('Đăng nhập hoặc tạo tài khoản miễn phí để nhận vé tham gia sự kiện.') }}
                        </div>

                        <a href="{{ route('login') }}" class="btn btn-primary w-100">
                            {{ __('Đăng nhập để đăng ký') }}
                        </a>
                    @else
                        @if(Auth::user()->role !== 'user')
                            <div class="p-3 rounded-3 bg-light border small text-secondary">
                                <div class="fw-bold text-dark mb-1">Tài khoản {{ Auth::user()->roleLabel() }}</div>
                                Hãy sử dụng tài khoản khách để đăng ký vé.
                            </div>
                        @elseif($registration && $registration->status === 'pending_payment')
                            <div class="alert alert-warning small mb-2">
                                <div class="fw-bold">Vé đang chờ thanh toán</div>
                                <div class="mt-1">
                                    {{ $registration->holdsSeat()
                                        ? 'Chỗ của bạn được giữ đến ' . $registration->payment_expires_at->format('H:i d/m/Y') . '.'
                                        : 'Đã quá hạn giữ chỗ. Bạn vẫn thanh toán được nếu còn chỗ và còn hạn đăng ký.' }}
                                </div>
                            </div>

                            @if(now()->lessThan($event->starts_at))
                                <form method="POST" action="{{ route('payments.pay', $registration) }}" class="d-grid gap-2">
                                    @csrf
                                    @include('events.partials.pay-methods')
                                    <button type="submit" class="btn btn-primary w-100">
                                        Thanh toán {{ $event->priceLabel() }}
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('payments.check', $registration) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                                    Tôi đã trả tiền, kiểm tra lại
                                </button>
                            </form>

                            @if(now()->lessThan($event->starts_at))
                                <form method="POST"
                                      action="{{ route('registrations.destroy', $registration) }}"
                                      onsubmit="return confirm('Bỏ giữ chỗ cho sự kiện này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                        Hủy giữ chỗ
                                    </button>
                                </form>
                            @endif
                        @elseif($registration && $registration->status === 'waitlisted')
                            <div class="alert alert-warning small mb-2">
                                <div class="fw-bold">Bạn đang ở danh sách chờ</div>
                                <div class="mt-1">
                                    Thứ tự của bạn: {{ $waitlistPosition }}. Chúng tôi sẽ gửi email khi bạn có chỗ.
                                </div>
                            </div>

                            @if(now()->lessThan($event->starts_at))
                                <form method="POST"
                                      action="{{ route('registrations.destroy', $registration) }}"
                                      onsubmit="return confirm('Bạn muốn rời danh sách chờ?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                        Rời danh sách chờ
                                    </button>
                                </form>
                            @endif
                        @elseif($registration && $registration->status === 'registered')
                            <div class="alert alert-success small mb-2">
                                <div class="fw-bold d-flex align-items-center gap-2">
                                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                                    <span>Bạn đã đăng ký tham gia</span>
                                </div>
                                <div class="mt-1">
                                    Đăng ký lúc: {{ $registration->registered_at->format('d/m/Y H:i') }}
                                </div>
                                @if($registration->checked_in_at)
                                    <div class="badge text-bg-success mt-2">Đã hoàn tất check-in</div>
                                @endif
                            </div>

                            <a href="{{ route('tickets.show', $registration) }}" class="btn btn-primary w-100">
                                <i class="bi bi-qr-code me-1" aria-hidden="true"></i>
                                Xem vé QR
                            </a>

                            @if($event->ends_at->isFuture())
                                <a href="{{ $event->googleCalendarUrl() }}"
                                   target="_blank" rel="noopener"
                                   class="btn btn-outline-secondary btn-sm w-100">
                                    <i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>
                                    Thêm vào Google Calendar
                                </a>
                            @endif

                            @if(!$registration->checked_in_at && now()->lessThan($event->starts_at))
                                <form method="POST"
                                      action="{{ route('registrations.destroy', $registration) }}"
                                      onsubmit="return confirm('Bạn có chắc chắn muốn hủy đăng ký tham gia sự kiện này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                        Hủy đăng ký sự kiện
                                    </button>
                                </form>
                            @endif

                            <a href="{{ route('registrations.index') }}" class="btn btn-light border btn-sm w-100">
                                Xem các sự kiện của tôi
                            </a>

                        @elseif($canRegister)
                            <form method="POST" action="{{ route('registrations.store', $event) }}" class="d-grid gap-2">
                                @csrf
                                @if($event->isPaid())
                                    @include('events.partials.pay-methods')
                                @endif
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-ticket-perforated me-1" aria-hidden="true"></i>
                                    {{ $event->isPaid() ? 'Đăng ký và thanh toán' : ($registration ? 'Đăng ký lại tham gia' : 'Đăng ký tham gia ngay') }}
                                </button>
                            </form>
                        @elseif($canJoinWaitlist)
                            <form method="POST" action="{{ route('registrations.waitlist', $event) }}">
                                @csrf
                                <button type="submit" class="btn btn-dark w-100">
                                    Vào danh sách chờ
                                </button>
                            </form>
                            <p class="small text-secondary mb-0">
                                Sự kiện đã hết chỗ. Khi có người hủy, người chờ lâu nhất sẽ được nhận vé.
                            </p>
                        @else
                            <div class="alert alert-warning small mb-0">
                                <div class="fw-bold mb-1">Hiện không thể đăng ký</div>
                                @if(now()->greaterThanOrEqualTo($event->starts_at))
                                    Sự kiện đã bắt đầu hoặc đã kết thúc.
                                @elseif(now()->greaterThan($event->registration_deadline))
                                    Đã hết thời hạn đăng ký sự kiện.
                                @elseif($remaining <= 0)
                                    Sự kiện đã đủ số lượng người đăng ký.
                                @else
                                    Sự kiện hiện chưa mở hoặc đã tạm đóng.
                                @endif
                            </div>
                        @endif
                    @endguest
                </div>
            </div>
        </div>

    </div>
</div>

@endsection
