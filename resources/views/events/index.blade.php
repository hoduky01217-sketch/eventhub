@extends('layouts.public')

@section('title', 'Khám phá sự kiện - EventHub')

@section('content')

<!-- Hero Slider (Bootstrap 5 Carousel) -->
<section class="container pt-4 pb-2">
    <div id="heroEventCarousel"
         class="carousel slide eh-hero-banner"
         data-bs-ride="carousel"
         data-bs-interval="5500">

        <!-- Indicators -->
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroEventCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
            <button type="button" data-bs-target="#heroEventCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
            <button type="button" data-bs-target="#heroEventCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
        </div>

        <!-- Slides -->
        <div class="carousel-inner">
            <!-- Slide 1: Brand Highlight -->
            <div class="carousel-item active">
                <img src="{{ asset('images/hero-concert.jpg') }}"
                     alt="Sân khấu sự kiện trực tiếp tại EventHub"
                     class="eh-hero-img">
                <div class="eh-hero-scrim"></div>

                <div class="position-relative z-1 h-100 d-flex align-items-center p-4 p-md-5 ms-md-4" style="max-width: 680px;">
                    <div>
                        <div class="mb-2">
                            <span class="eh-sticker-eyebrow text-uppercase">{{ __('Trải nghiệm trực tiếp') }}</span>
                        </div>

                        <h1 class="d-flex flex-column align-items-start gap-1 fw-bold text-uppercase lh-1 mb-4 display-6">
                            <span class="eh-sticker-line-1">{{ __('Từ đêm nhạc sôi động') }}</span>
                            <span class="eh-sticker-line-2 ms-sm-4">{{ __('Đến hội thảo đỉnh cao') }}</span>
                        </h1>

                        <a href="#events-list" class="btn btn-light rounded-pill px-4 py-2 fw-bold">
                            {{ __('Khám phá sự kiện') }}
                        </a>
                    </div>
                </div>
            </div>

            <!-- Slide 2: Music Festival -->
            <div class="carousel-item">
                <img src="{{ asset('storage/events/music-festival.jpg') }}"
                     alt="Lễ hội âm nhạc mùa hè 2026"
                     class="eh-hero-img">
                <div class="eh-hero-scrim"></div>

                <div class="position-relative z-1 h-100 d-flex align-items-center p-4 p-md-5 ms-md-4" style="max-width: 680px;">
                    <div>
                        <div class="mb-2">
                            <span class="eh-sticker-eyebrow text-uppercase">{{ __('Âm nhạc ngoài trời') }}</span>
                        </div>

                        <h2 class="d-flex flex-column align-items-start gap-1 fw-bold text-uppercase lh-1 mb-4 display-6">
                            <span class="eh-sticker-line-1">{{ __('Lễ hội âm nhạc') }}</span>
                            <span class="eh-sticker-line-2 ms-sm-4">{{ __('Mùa hè 2026') }}</span>
                        </h2>

                        <a href="{{ route('events.show', 'le-hoi-am-nhac-mua-he-2026') }}" class="btn btn-light rounded-pill px-4 py-2 fw-bold">
                            {{ __('Xem chi tiết & Đặt vé') }}
                        </a>
                    </div>
                </div>
            </div>

            <!-- Slide 3: AI Tech Conference -->
            <div class="carousel-item">
                <img src="{{ asset('storage/events/ai-conference.jpg') }}"
                     alt="Hội thảo công nghệ AI 2026"
                     class="eh-hero-img">
                <div class="eh-hero-scrim"></div>

                <div class="position-relative z-1 h-100 d-flex align-items-center p-4 p-md-5 ms-md-4" style="max-width: 680px;">
                    <div>
                        <div class="mb-2">
                            <span class="eh-sticker-eyebrow text-uppercase">{{ __('Công nghệ & Kết nối') }}</span>
                        </div>

                        <h2 class="d-flex flex-column align-items-start gap-1 fw-bold text-uppercase lh-1 mb-4 display-6">
                            <span class="eh-sticker-line-1">{{ __('Hội thảo công nghệ') }}</span>
                            <span class="eh-sticker-line-2 ms-sm-4">AI Summit 2026</span>
                        </h2>

                        <a href="{{ route('events.show', 'hoi-thao-cong-nghe-ai-2026') }}" class="btn btn-light rounded-pill px-4 py-2 fw-bold">
                            {{ __('Giữ chỗ ngay') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Controls -->
        <button class="carousel-control-prev" type="button" data-bs-target="#heroEventCarousel" data-bs-slide="prev" aria-label="Slide trước">
            <span class="eh-carousel-arrow"><i class="bi bi-chevron-left" aria-hidden="true"></i></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroEventCarousel" data-bs-slide="next" aria-label="Slide tiếp theo">
            <span class="eh-carousel-arrow"><i class="bi bi-chevron-right" aria-hidden="true"></i></span>
        </button>
    </div>
</section>

<!-- Category Icon Circle Strip -->
<section class="container py-4 border-bottom">
    <div class="d-flex flex-wrap justify-content-center gap-3 gap-md-4 py-2">
        <a href="{{ route('home', array_merge(request()->except(['category_id', 'page']))) }}"
           class="eh-cat-item d-flex flex-column align-items-center gap-2 text-center {{ !request('category_id') ? 'active' : '' }}">
            <span class="eh-cat-circle">
                <i class="bi bi-grid" aria-hidden="true"></i>
            </span>
            <span class="small fw-semibold">{{ __('Tất cả') }}</span>
        </a>

        @foreach($categories as $category)
            @php
                $isActive = request('category_id') == $category->id;
                $catLower = mb_strtolower($category->name);
                $iconClass = 'bi-ticket-perforated';
                if (str_contains($catLower, 'nhạc') || str_contains($catLower, 'music')) {
                    $iconClass = 'bi-music-note-beamed';
                } elseif (str_contains($catLower, 'thể thao') || str_contains($catLower, 'sport')) {
                    $iconClass = 'bi-trophy';
                } elseif (str_contains($catLower, 'công nghệ') || str_contains($catLower, 'tech')) {
                    $iconClass = 'bi-cpu';
                } elseif (str_contains($catLower, 'giáo dục') || str_contains($catLower, 'workshop')) {
                    $iconClass = 'bi-mortarboard';
                } elseif (str_contains($catLower, 'nghệ thuật') || str_contains($catLower, 'art')) {
                    $iconClass = 'bi-palette';
                }
            @endphp
            <a href="{{ route('home', array_merge(request()->except('page'), ['category_id' => $category->id])) }}"
               class="eh-cat-item d-flex flex-column align-items-center gap-2 text-center {{ $isActive ? 'active' : '' }}">
                <span class="eh-cat-circle">
                    <i class="bi {{ $iconClass }}" aria-hidden="true"></i>
                </span>
                <span class="small fw-semibold">{{ $category->displayName() }}</span>
            </a>
        @endforeach
    </div>
</section>

<!-- Ticketgo-style Event Listing Section -->
<section id="events-list" class="container py-5">
    <!-- Section Header + Filter Pills -->
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-2">
            <span class="eh-section-bar"></span>
            <h2 class="h4 fw-bold text-uppercase mb-0">
                {{ request()->filled('q') ? 'Kết quả cho "' . request('q') . '"' : __('Sự kiện nổi bật') }}
            </h2>
            <span class="badge rounded-pill text-bg-light border text-primary fw-semibold ms-1">
                {{ $events->total() }} {{ __('sự kiện') }}
            </span>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <ul class="nav nav-pills bg-light p-1 rounded-3 small fw-semibold">
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 {{ $period === 'available' ? 'active' : 'text-secondary' }}"
                       href="{{ route('home', array_merge(request()->except('page'), ['period' => 'available'])) }}">
                        {{ __('Sắp diễn ra') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 {{ $period === 'upcoming' ? 'active' : 'text-secondary' }}"
                       href="{{ route('home', array_merge(request()->except('page'), ['period' => 'upcoming'])) }}">
                        {{ __('Chưa bắt đầu') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 {{ $period === 'ended' ? 'active' : 'text-secondary' }}"
                       href="{{ route('home', array_merge(request()->except('page'), ['period' => 'ended'])) }}">
                        {{ __('Đã kết thúc') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link py-1 px-3 {{ $period === 'all' ? 'active' : 'text-secondary' }}"
                       href="{{ route('home', array_merge(request()->except('page'), ['period' => 'all'])) }}">
                        {{ __('Tất cả') }}
                    </a>
                </li>
            </ul>

            @if(request()->filled('q') || request()->filled('category_id') || request('period', 'available') !== 'available')
                <a href="{{ route('home') }}" class="btn btn-outline-danger btn-sm">
                    {{ __('Xóa lọc') }}
                </a>
            @endif
        </div>
    </div>

    <!-- Bootstrap Grid of Event Cards -->
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        @forelse($events as $event)
            @php
                $isEnded = now()->greaterThan($event->ends_at);
                $isStarted = now()->greaterThanOrEqualTo($event->starts_at);
                $isFull = $event->registered_count >= $event->capacity;
                $fillPercent = $event->capacity > 0 ? min(100, round(($event->registered_count / $event->capacity) * 100)) : 0;

                $posterColors = [
                    0 => '#1b4332',
                    1 => '#1d3557',
                    2 => '#7c2d12',
                    3 => '#212529',
                ];
                $posterBg = $posterColors[$event->category_id % 4] ?? '#212529';
            @endphp

            <div class="col">
                <article class="eh-event-card h-100 d-flex flex-column">
                    <!-- Cover -->
                    <a href="{{ route('events.show', $event->slug) }}" class="eh-event-cover text-decoration-none">
                        @if($event->cover_image)
                            <img src="{{ asset('storage/' . $event->cover_image) }}"
                                 alt="{{ $event->title }}"
                                 loading="lazy">
                        @else
                            <div class="w-100 h-100 p-4 d-flex flex-column justify-content-between text-white"
                                 style="background-color: {{ $posterBg }};">
                                <div class="d-flex justify-content-between align-items-center small opacity-75 fw-semibold">
                                    <span>{{ mb_strtoupper($event->category->displayName()) }}</span>
                                    <span>{{ $event->starts_at->format('H:i') }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-end">
                                    <span class="display-6 fw-bold lh-1">{{ $event->starts_at->format('d/m') }}</span>
                                    <i class="bi bi-ticket-perforated fs-3 opacity-75" aria-hidden="true"></i>
                                </div>
                            </div>
                        @endif

                        <!-- Top-Left Category Tag -->
                        <span class="position-absolute top-0 start-0 m-3 badge bg-white text-dark border fw-semibold">
                            {{ $event->category->displayName() }}
                        </span>

                        <!-- Top-Right Status Tag -->
                        <span class="position-absolute top-0 end-0 m-3 badge {{ $isEnded ? 'text-bg-dark' : ($isFull ? 'text-bg-danger' : ($isStarted ? 'text-bg-success' : 'text-bg-primary')) }}">
                            @if($isEnded)
                                {{ __('Đã kết thúc') }}
                            @elseif($isFull)
                                {{ __('Hết vé') }}
                            @elseif($isStarted)
                                {{ __('Đang diễn ra') }}
                            @else
                                {{ __('Mở bán vé') }}
                            @endif
                        </span>
                    </a>

                    <!-- Card Body -->
                    <div class="p-4 d-flex flex-column flex-grow-1 justify-content-between">
                        <div>
                            <h3 class="h6 fw-bold mb-2">
                                <a href="{{ route('events.show', $event->slug) }}"
                                   class="text-decoration-none text-dark stretched-link-title">
                                    {{ $event->title }}
                                </a>
                            </h3>

                            <!-- Price Highlight -->
                            <p class="fw-bold text-primary mb-3">
                                {{ $event->priceLabel() }}
                            </p>

                            <!-- Date & Location -->
                            <div class="d-flex flex-column gap-2 small text-secondary">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar-event" aria-hidden="true"></i>
                                    <span>{{ $event->starts_at->format('d/m/Y · H:i') }}</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-geo-alt" aria-hidden="true"></i>
                                    <span class="text-truncate">{{ $event->location }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Ticket Stub Footer -->
                        <div class="mt-4 pt-3 eh-ticket-divider d-flex align-items-center justify-content-between gap-3">
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between small text-secondary mb-1">
                                    <span>{{ $event->registered_count }}/{{ $event->capacity }} {{ __('chỗ') }}</span>
                                    <span class="fw-semibold {{ $isFull ? 'text-danger' : '' }}">{{ $fillPercent }}%</span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar {{ $fillPercent >= 90 ? 'bg-danger' : ($fillPercent >= 60 ? 'bg-warning' : 'bg-primary') }}"
                                         role="progressbar"
                                         style="width: {{ $fillPercent }}%;"
                                         aria-valuenow="{{ $fillPercent }}"
                                         aria-valuemin="0"
                                         aria-valuemax="100"></div>
                                </div>
                            </div>

                            <a href="{{ route('events.show', $event->slug) }}"
                               class="btn btn-sm btn-outline-primary flex-shrink-0">
                                {{ $isEnded ? __('Xem lại') : __('Đặt vé') }}
                            </a>
                        </div>
                    </div>
                </article>
            </div>

        @empty
            <div class="col-12">
                <div class="text-center py-5 px-4 bg-light rounded-4 border">
                    <i class="bi bi-search fs-1 text-secondary mb-3 d-block" aria-hidden="true"></i>
                    <h3 class="h5 fw-bold mb-2">Không tìm thấy sự kiện nào</h3>
                    <p class="text-secondary small mb-4">
                        Không có sự kiện nào khớp với từ khóa hoặc bộ lọc hiện tại.
                    </p>
                    <a href="{{ route('home') }}" class="btn btn-primary">
                        Xem tất cả sự kiện
                    </a>
                </div>
            </div>
        @endforelse
    </div>

    <!-- Bootstrap 5 Pagination -->
    @if($events->hasPages())
        <div class="mt-5 d-flex justify-content-center">
            {{ $events->links() }}
        </div>
    @endif
</section>

@endsection
