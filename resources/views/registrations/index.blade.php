@extends('layouts.public')

@section('title', 'Vé của tôi - EventHub')

@section('content')

<div class="container py-4 py-lg-5" style="max-width: 960px;">

    <!-- Header -->
    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3 mb-4 pb-3 border-bottom">
        <div class="d-flex align-items-center gap-3">
            <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary bg-opacity-10 text-primary flex-shrink-0" style="width: 44px; height: 44px;">
                <i class="bi bi-ticket-perforated fs-5" aria-hidden="true"></i>
            </span>
            <div>
                <h1 class="h3 fw-bold mb-0">Sự kiện của tôi</h1>
                <p class="small text-secondary mb-0">
                    Quản lý vé và danh sách các sự kiện bạn đã đăng ký tham gia.
                </p>
            </div>
        </div>

        <a href="{{ route('home') }}" class="btn btn-dark btn-sm align-self-start align-self-sm-auto">
            <i class="bi bi-search me-1" aria-hidden="true"></i>Khám phá thêm
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger small mb-4">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <div class="d-flex flex-column gap-3">
        @forelse($registrations as $registration)
            @php
                $event = $registration->event;
            @endphp

            <div class="bg-white border rounded-3 p-3 p-sm-4">
                <div class="row g-3 align-items-center">

                    <!-- Thumbnail -->
                    <div class="col-12 col-sm-auto">
                        <div class="position-relative rounded-2 overflow-hidden bg-light border" style="width: 168px; height: 112px;">
                            @if($event->cover_image)
                                <img src="{{ asset('storage/' . $event->cover_image) }}"
                                     alt="{{ $event->title }}"
                                     class="w-100 h-100 object-fit-cover">
                            @else
                                <div class="w-100 h-100 d-flex align-items-center justify-content-center text-primary bg-primary bg-opacity-10">
                                    <i class="bi bi-ticket-perforated fs-2" aria-hidden="true"></i>
                                </div>
                            @endif

                            <div class="position-absolute top-0 start-0 m-2 px-2 py-1 rounded bg-white border text-center lh-1">
                                <span class="d-block text-primary fw-bold" style="font-size: 10px;">Thg {{ $event->starts_at->format('m') }}</span>
                                <span class="d-block fw-bold text-dark small">{{ $event->starts_at->format('d') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Event Details -->
                    <div class="col min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge text-bg-light border text-dark">{{ $event->category->displayName() }}</span>

                            @if($registration->status === 'registered' && $event->status === 'cancelled')
                                <span class="badge text-bg-danger">Sự kiện đã bị hủy</span>
                            @elseif($registration->status === 'pending_payment')
                                <span class="badge text-bg-warning">
                                    {{ $event->status === 'cancelled' ? 'Sự kiện đã bị hủy' : 'Chờ thanh toán' }}
                                </span>
                            @elseif($registration->status === 'waitlisted')
                                <span class="badge text-bg-warning">
                                    {{ $event->status === 'cancelled' ? 'Sự kiện đã bị hủy' : 'Danh sách chờ' }}
                                </span>
                            @elseif($registration->status === 'registered')
                                <span class="badge text-bg-success">Đã đăng ký</span>
                            @else
                                <span class="badge text-bg-secondary">Đã hủy</span>
                            @endif

                            @if($registration->checked_in_at)
                                <span class="badge text-bg-info">Đã check-in</span>
                            @endif
                        </div>

                        <h2 class="h6 fw-bold mb-2 text-truncate">{{ $event->title }}</h2>

                        <div class="d-flex flex-wrap gap-3 small text-secondary mb-1">
                            <span><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $event->starts_at->format('d/m/Y · H:i') }}</span>
                            <span class="text-truncate" style="max-width: 240px;"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $event->location }}</span>
                        </div>

                        <div class="text-secondary" style="font-size: 0.75rem;">
                            Đăng ký lúc: {{ $registration->registered_at->format('d/m/Y H:i') }}
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="col-12 col-md-auto">
                        <div class="d-flex flex-row flex-md-column flex-wrap gap-2">
                            @if($registration->status === 'pending_payment' && $event->status === 'published' && $event->category->is_active)
                                <a href="{{ route('events.show', $event->slug) }}" class="btn btn-primary btn-sm">
                                    Thanh toán
                                </a>

                                <form method="POST" action="{{ route('payments.check', $registration) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm w-100">
                                        Kiểm tra thanh toán
                                    </button>
                                </form>
                            @endif

                            @if($registration->status === 'registered' && $event->status !== 'cancelled')
                                <a href="{{ route('tickets.show', $registration) }}" class="btn btn-primary btn-sm">
                                    Xem vé QR
                                </a>
                            @endif

                            @if($event->status === 'published' && $event->category->is_active)
                                <a href="{{ route('events.show', $event->slug) }}" class="btn btn-dark btn-sm">
                                    Xem chi tiết
                                </a>
                            @else
                                <span class="small text-secondary fst-italic py-1">Sự kiện ẩn</span>
                            @endif

                            @if($registration->checked_in_at && $event->status === 'published' && $event->category->is_active && $event->ends_at->isPast())
                                <a href="{{ route('events.show', $event->slug) }}#reviews" class="btn btn-outline-warning btn-sm">
                                    Đánh giá
                                </a>
                            @endif

                            @if(
                                in_array($registration->status, ['registered', 'pending_payment', 'waitlisted'], true) &&
                                $event->status !== 'cancelled' &&
                                !$registration->checked_in_at &&
                                now()->lessThan($event->starts_at)
                            )
                                <form method="POST"
                                      action="{{ route('registrations.destroy', $registration) }}"
                                      onsubmit="return confirm('Bạn có chắc chắn muốn hủy đăng ký tham gia sự kiện này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                                        {{ $registration->status === 'waitlisted' ? 'Rời hàng chờ' : 'Hủy vé' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                </div>
            </div>
        @empty
            <div class="bg-light border rounded-4 p-5 text-center">
                <i class="bi bi-ticket-perforated fs-1 text-primary mb-3 d-block" aria-hidden="true"></i>
                <h3 class="h6 fw-bold mb-1">Bạn chưa đăng ký sự kiện nào</h3>
                <p class="small text-secondary mb-4 mx-auto" style="max-width: 360px;">
                    Khám phá các sự kiện, workshop và lễ hội đang mở bán vé để nhận vé QR tham gia.
                </p>
                <a href="{{ route('home') }}" class="btn btn-primary btn-sm">
                    Khám phá ngay
                </a>
            </div>
        @endforelse
    </div>

    @if($registrations->hasPages())
        <div class="mt-4 d-flex justify-content-center">
            {{ $registrations->links() }}
        </div>
    @endif

</div>

@endsection
