<?php

namespace App\Console\Commands;

use App\Services\PaymentService;
use Illuminate\Console\Command;

class ExpirePayments extends Command
{
    protected $signature = 'payments:expire';

    protected $description = 'Đối chiếu giao dịch VNPay và thu hồi chỗ quá hạn thanh toán';

    public function handle(PaymentService $payments): int
    {
        $released = $payments->expireOverdue();

        $this->info("Đã thu hồi {$released} chỗ quá hạn thanh toán.");

        return self::SUCCESS;
    }
}
