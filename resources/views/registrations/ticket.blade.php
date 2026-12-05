@extends('layouts.public')

@section('title', 'Vé tham gia sự kiện - EventHub')

@section('content')

<div class="container py-4 py-lg-5" style="max-width: 720px; print-color-adjust: exact; -webkit-print-color-adjust: exact;">

    <a href="{{ route('registrations.index') }}"
       class="print:hidden btn btn-light btn-sm border fw-semibold d-inline-flex align-items-center gap-1 mb-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Quay lại sự kiện của tôi</span>
    </a>

    <div class="bg-white border rounded-4 overflow-hidden shadow-sm">
        <!-- Ticket Header -->
        <div class="bg-primary text-white px-4 py-4 text-center">
            <i class="bi bi-ticket-perforated-fill fs-2 mb-2 d-block" aria-hidden="true"></i>
            <h1 class="h4 fw-bold text-white mb-1">EventHub</h1>
            <p class="small text-uppercase mb-0 opacity-75">Vé tham gia sự kiện chính thức</p>
        </div>

        <!-- Ticket Body -->
        <div class="p-4 p-sm-5">
            <div class="text-center mb-4">
                <h2 class="h4 fw-bold mb-1">{{ $registration->event->title }}</h2>
                <p class="small text-secondary mb-0">{{ $registration->event->category->displayName() }}</p>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-sm-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="small text-secondary fw-semibold">Người tham gia</div>
                        <div class="fw-bold text-dark mt-1">{{ $registration->user->name }}</div>
                    </div>
                </div>

                <div class="col-sm-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="small text-secondary fw-semibold">Mã đăng ký</div>
                        <div class="fw-bold text-primary mt-1 font-monospace">#{{ $registration->id }}</div>
                    </div>
                </div>

                <div class="col-sm-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="small text-secondary fw-semibold">Thời gian</div>
                        <div class="fw-bold text-dark mt-1">{{ $registration->event->starts_at->format('d/m/Y H:i') }}</div>
                    </div>
                </div>

                <div class="col-sm-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="small text-secondary fw-semibold">Địa điểm</div>
                        <div class="fw-bold text-dark mt-1">{{ $registration->event->location }}</div>
                    </div>
                </div>
            </div>

            <!-- QR Code -->
            <div class="eh-ticket-divider pt-4 text-center">
                <h3 class="h6 fw-bold mb-3">Mã QR Check-in</h3>

                <div class="d-inline-block bg-white border rounded-3 p-3">
                    <img src="{{ $qrImage }}"
                         alt="Mã QR vé tham gia"
                         style="width: 220px; height: 220px;">
                </div>

                <p class="small text-secondary mt-3 mb-0">
                    Xuất trình mã QR này cho ban tổ chức tại sự kiện để hoàn tất check-in.
                </p>

                <details class="print:hidden mt-4 text-start border rounded-3 p-3 bg-light">
                    <summary class="small fw-semibold text-primary" style="cursor: pointer;">
                        Không quét được QR? Hiển thị mã vé
                    </summary>
                    <p class="mt-2 mb-1 small text-secondary">
                        Chỉ cung cấp mã này cho nhân viên khi check-in.
                    </p>
                    <code class="d-block p-2 bg-white border rounded small text-break user-select-all text-dark">
                        {{ $registration->qr_token }}
                    </code>
                </details>

                @if($registration->checked_in_at)
                    <div class="alert alert-success small fw-semibold mt-4 mb-0">
                        <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>
                        Đã check-in lúc {{ $registration->checked_in_at->format('d/m/Y H:i') }}
                    </div>
                @elseif($registration->event->status === 'cancelled')
                    <div class="alert alert-danger small fw-semibold mt-4 mb-0">
                        Sự kiện đã bị hủy. Vé không còn hiệu lực.
                    </div>
                @else
                    <div class="alert alert-warning small fw-semibold mt-4 mb-0">
                        Chưa check-in
                    </div>
                @endif
            </div>

            <div class="mt-4 d-flex flex-wrap justify-content-center gap-2 print:hidden">
                <button onclick="window.print()" class="btn btn-primary px-4">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>In vé
                </button>

                @if($registration->event->ends_at->isFuture() && $registration->event->status !== 'cancelled')
                    <a href="{{ $registration->event->googleCalendarUrl() }}"
                       target="_blank" rel="noopener"
                       class="btn btn-outline-secondary">
                        <i class="bi bi-calendar-plus me-1" aria-hidden="true"></i>Thêm vào Google Calendar
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>

@endsection
