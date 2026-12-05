<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const STATUSES = [
        'pending' => 'Đang chờ',
        'paid' => 'Đã thanh toán',
        'failed' => 'Thất bại',
        'expired' => 'Hết hạn',
        'cancelled' => 'Đã hủy',
        'refund_required' => 'Cần hoàn tiền',
        'refunded' => 'Đã hoàn tiền',
    ];

    // Tiền đã về, không xử lý lại
    public const SETTLED = ['paid', 'refund_required', 'refunded'];

    public const METHODS = [
        'payWithATM' => 'Thẻ ATM nội địa',
        'captureWallet' => 'Ví MoMo',
    ];

    protected $fillable = [
        'registration_id',
        'order_id',
        'amount',
        'method',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'result_code' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
