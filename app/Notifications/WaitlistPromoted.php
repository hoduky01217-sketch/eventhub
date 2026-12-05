<?php

namespace App\Notifications;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaitlistPromoted extends Notification implements ShouldQueue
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

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return !$notifiable->trashed()
            && (bool) $this->registration->fresh()?->holdsSeat();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $event = $this->registration->event;

        if ($this->registration->status === 'pending_payment') {
            return (new MailMessage)
                ->subject('Bạn đã có chỗ, hãy thanh toán: ' . $event->title)
                ->greeting('Xin chào ' . $notifiable->name . '!')
                ->line('Một chỗ đã trống cho sự kiện "' . $event->title . '" và đang được giữ cho bạn.')
                ->line('Giá vé: ' . $event->priceLabel())
                ->line('Vui lòng thanh toán trước ' . $this->registration->payment_expires_at->format('d/m/Y H:i') . '.')
                ->action('Thanh toán ngay', route('events.show', $event->slug));
        }

        return (new MailMessage)
            ->subject('Bạn đã có chỗ: ' . $event->title)
            ->greeting('Xin chào ' . $notifiable->name . '!')
            ->line('Một chỗ đã trống và bạn được chuyển từ danh sách chờ sang danh sách tham gia sự kiện "' . $event->title . '".')
            ->line('Thời gian: ' . $event->starts_at->format('d/m/Y H:i'))
            ->line('Địa điểm: ' . $event->location)
            ->action('Xem vé QR', route('tickets.show', $this->registration))
            ->line('Nếu không tham gia được, vui lòng hủy vé để nhường chỗ cho người khác.');
    }
}
