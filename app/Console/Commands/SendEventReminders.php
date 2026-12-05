<?php

namespace App\Console\Commands;

use App\Models\Registration;
use App\Notifications\EventReminder;
use Illuminate\Console\Command;

class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders';

    protected $description = 'Gửi email nhắc lịch cho các sự kiện sắp diễn ra';

    public function handle(): int
    {
        $sent = 0;
        $until = now()->addHours(config('eventhub.reminder_hours'));

        Registration::with(['user', 'event'])
            ->where('status', 'registered')
            ->whereNull('reminder_sent_at')
            ->whereNull('checked_in_at')
            ->whereHas('user', fn ($q) => $q->whereNull('deleted_at'))
            ->whereHas('event', fn ($q) => $q
                ->where('status', 'published')
                ->where('starts_at', '>', now())
                ->where('starts_at', '<=', $until))
            ->chunkById(100, function ($registrations) use (&$sent) {
                foreach ($registrations as $registration) {
                    // Giành quyền gửi trước để hai tiến trình không gửi trùng
                    $claimed = Registration::whereKey($registration->id)
                        ->whereNull('reminder_sent_at')
                        ->update(['reminder_sent_at' => now()]);

                    if ($claimed === 1) {
                        $registration->user->notify(new EventReminder($registration));
                        $sent++;
                    }
                }
            });

        $this->info("Đã đưa {$sent} email nhắc lịch vào hàng đợi.");

        return self::SUCCESS;
    }
}
