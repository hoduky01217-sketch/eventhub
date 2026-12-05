<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'category_id',
        'title',
        'slug',
        'description',
        'location',
        'cover_image',
        'starts_at',
        'ends_at',
        'registration_deadline',
        'capacity',
        'price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'capacity' => 'integer',
            'price' => 'integer',
        ];
    }

    // Chuyên mục chứa sự kiện
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Admin tạo sự kiện
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPaid(): bool
    {
        return $this->price > 0;
    }

    public function priceLabel(): string
    {
        return $this->isPaid()
            ? number_format($this->price, 0, ',', '.') . ' ₫'
            : __('Miễn phí');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    // Chỉ người đã check-in được đánh giá, sau khi sự kiện kết thúc
    public function canBeReviewedBy(?User $user): bool
    {
        return $user !== null
            && $user->role === 'user'
            && $this->status === 'published'
            && $this->ends_at->isPast()
            && $this->registrations()
                ->where('user_id', $user->id)
                ->where('status', 'registered')
                ->whereNotNull('checked_in_at')
                ->exists();
    }

    // Liên kết mở biểu mẫu tạo lịch của Google
    public function googleCalendarUrl(): string
    {
        $format = fn ($date) => $date->copy()->utc()->format('Ymd\THis\Z');

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => $this->title,
            'dates' => $format($this->starts_at) . '/' . $format($this->ends_at),
            'location' => $this->location,
            'details' => route('events.show', $this->slug),
        ]);
    }

    // Danh sách đăng ký
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }
}