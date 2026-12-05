<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Registration extends Model
{
    public const STATUSES = [
        'registered' => 'Đã đăng ký',
        'pending_payment' => 'Chờ thanh toán',
        'waitlisted' => 'Danh sách chờ',
        'cancelled' => 'Đã hủy',
    ];

    // Vé đang chiếm một chỗ: đã đăng ký, hoặc đang chờ thanh toán còn hạn
    public function scopeOccupying(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('status', 'registered')
            ->orWhere(fn (Builder $pending) => $pending
                ->where('status', 'pending_payment')
                ->where('payment_expires_at', '>', now())));
    }

    public function holdsSeat(): bool
    {
        return $this->status === 'registered'
            || ($this->status === 'pending_payment'
                && $this->payment_expires_at?->isFuture());
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // Gọi khi vé bị hủy: bỏ giao dịch đang chờ, ghi nhận khoản cần hoàn.
    // Không trả về giá trị: false sẽ làm each() của collection dừng giữa chừng
    public function releasePayments(): void
    {
        $this->payments()
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        $this->payments()
            ->where('status', 'paid')
            ->update(['status' => 'refund_required']);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    protected $fillable = [
        'event_id',
        'user_id',
        'status',
        'qr_token',
        'registered_at',
    ];

    protected $hidden = [
        'qr_token',
    ];

    protected function casts(): array
    {
        return [
            'registered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'payment_expires_at' => 'datetime',
        ];
    }

    // Sự kiện được đăng ký
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    // Người đăng ký
    public function user(): BelongsTo
    {
        // Vẫn hiển thị lịch sử của tài khoản đã xóa
        return $this->belongsTo(User::class)->withTrashed();
    }

    // Admin xác nhận check-in
    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by')->withTrashed();
    }
}