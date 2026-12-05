<?php

namespace App\Notifications;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventReminder extends Notification implements ShouldQueue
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
        $registration = $this->registration->fresh();

        return !$notifiable->trashed()
            && $registration?->status === 'registered'
            && $registration->event->status === 'published'
            && $registration->event->starts_at->isFuture();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $event = $this->registration->event;

        return (new MailMessage)
            ->subject('Nhắc lịch: ' . $event->title)
            ->greeting('Xin chào ' . $notifiable->name . '!')
            ->line('Sự kiện "' . $event->title . '" sắp diễn ra.')
            ->line('Thời gian: ' . $event->starts_at->format('d/m/Y H:i'))
            ->line('Địa điểm: ' . $event->location)
            ->action('Xem vé QR', route('tickets.show', $this->registration));
    }
}
