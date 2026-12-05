<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventCancelled extends Notification implements ShouldQueue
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
        return !$notifiable->trashed()
            && $this->event->fresh()?->status === 'cancelled';
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Sự kiện đã bị hủy: ' . $this->event->title)
            ->greeting('Xin chào ' . $notifiable->name . '!')
            ->line('Rất tiếc, sự kiện "' . $this->event->title . '" đã bị hủy.')
            ->line('Thời gian dự kiến: ' . $this->event->starts_at->format('d/m/Y H:i'))
            ->line('Vé của bạn không còn hiệu lực.')
            ->line($this->event->isPaid() ? 'Nếu bạn đã thanh toán, ban tổ chức sẽ hoàn tiền cho bạn.' : 'Cảm ơn bạn đã quan tâm.')
            ->action('Xem sự kiện khác', route('home'));
    }
}
