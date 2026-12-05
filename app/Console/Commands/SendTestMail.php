<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendTestMail extends Command
{
    protected $signature = 'mail:test {email : Địa chỉ nhận thư thử}';

    protected $description = 'Gửi một email thử để kiểm tra cấu hình SMTP';

    public function handle(): int
    {
        $email = $this->argument('email');

        $this->line('Mailer đang dùng: ' . config('mail.default'));

        try {
            Mail::raw(
                'Nếu bạn đọc được thư này thì EventHub đã gửi email thành công.',
                fn ($message) => $message->to($email)->subject('EventHub - Thư thử')
            );
        } catch (Throwable $e) {
            $this->error('Gửi thất bại: ' . $e->getMessage());

            return self::FAILURE;
        }

        if (config('mail.default') === 'log') {
            $this->warn('Mailer là "log": thư chỉ được ghi vào storage/logs/laravel.log.');
        } else {
            $this->info("Đã gửi đến {$email}.");
        }

        return self::SUCCESS;
    }
}
