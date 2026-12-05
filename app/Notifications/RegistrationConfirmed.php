<?php

namespace App\Notifications;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Registration $registration)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    // Không gửi nếu tài khoản đã xóa hoặc vé đã hủy trong lúc chờ gửi
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return !$notifiable->trashed()
            && $this->registration->fresh()?->status === 'registered';
    }

    public function toMail(object $notifiable): MailMessage
    {
        $event = $this->registration->event;

        return (new MailMessage)
            ->subject('Đăng ký thành công: ' . $event->title)
            ->greeting('Xin chào ' . $notifiable->name . '!')
            ->line('Bạn đã đăng ký tham gia sự kiện "' . $event->title . '".')
            ->line('Thời gian: ' . $event->starts_at->format('d/m/Y H:i'))
            ->line('Địa điểm: ' . $event->location)
            ->action('Xem vé QR', route('tickets.show', $this->registration))
            ->line('Vui lòng xuất trình mã QR khi đến tham dự.');
    }
}
