<?php

return [

    // Bắt buộc xác thực email trước khi đăng ký sự kiện.
    // Chỉ nên bật khi đã cấu hình gửi email thật.
    'require_verified_email' => (bool) env('EVENTHUB_REQUIRE_VERIFIED_EMAIL', false),

    // Gửi email nhắc lịch trước giờ bắt đầu bao nhiêu giờ
    'reminder_hours' => (int) env('EVENTHUB_REMINDER_HOURS', 24),

];
