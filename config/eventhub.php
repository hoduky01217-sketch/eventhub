<?php

return [

    // Bắt buộc xác thực email trước khi đăng ký sự kiện.
    // Chỉ nên bật khi đã cấu hình gửi email thật.
    'require_verified_email' => (bool) env('EVENTHUB_REQUIRE_VERIFIED_EMAIL', false),

    // Tài khoản quản trị do AdminSeeder tạo
    'admin' => [
        'name' => env('ADMIN_NAME', 'Quản trị viên'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    // Thời gian giữ chỗ để thanh toán
    'payment_hold_minutes' => (int) env('EVENTHUB_PAYMENT_HOLD_MINUTES', 15),

    // Người được đôn từ danh sách chờ có thêm thời gian
    'waitlist_payment_hours' => (int) env('EVENTHUB_WAITLIST_PAYMENT_HOURS', 24),

    // Gửi email nhắc lịch trước giờ bắt đầu bao nhiêu giờ
    'reminder_hours' => (int) env('EVENTHUB_REMINDER_HOURS', 24),

];
