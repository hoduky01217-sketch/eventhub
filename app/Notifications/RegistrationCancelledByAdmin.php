<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationCancelledByAdmin extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Event $event)
    {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return !$notifiable->trashed();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Vé đã bị hủy: ' . $this->event->title)
            ->greeting('Xin chào ' . $notifiable->name . '!')
            ->line('Ban tổ chức đã hủy đăng ký của bạn cho sự kiện "' . $this->event->title . '".')
            ->line('Nếu bạn đã thanh toán, ban tổ chức sẽ hoàn tiền cho bạn.')
            ->line('Nếu cần giải đáp, vui lòng liên hệ ban tổ chức.');
    }
}
