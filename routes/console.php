<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cần chạy "php artisan schedule:work" (hoặc cron schedule:run)
Schedule::command('events:send-reminders')
    ->hourly()
    ->withoutOverlapping();

// Đối chiếu giao dịch VNPay và thu hồi chỗ quá hạn
Schedule::command('payments:expire')
    ->everyFiveMinutes()
    ->withoutOverlapping();
