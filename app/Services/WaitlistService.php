<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\WaitlistPromoted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WaitlistService
{
    // Vào danh sách chờ khi sự kiện đã hết chỗ
    public function join(Event $event, User $user): Registration
    {
        if ($user->role !== 'user') {
            abort(403, 'Chỉ tài khoản User được vào danh sách chờ.');
        }

        return DB::transaction(function () use ($event, $user) {

            $event = Event::whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $event->status !== 'published' ||
                !$event->category()->where('is_active', true)->exists() ||
                now()->greaterThan($event->registration_deadline) ||
                now()->greaterThanOrEqualTo($event->starts_at)
            ) {
                $this->fail('Sự kiện không còn mở đăng ký.');
            }

            $registration = Registration::where('event_id', $event->id)
                ->where('user_id', $user->id)
                ->first();

            if ($registration && $registration->status !== 'cancelled') {
                $this->fail('Bạn đã đăng ký hoặc đang ở danh sách chờ.');
            }

            if ($this->registeredCount($event) < $event->capacity) {
                $this->fail('Sự kiện vẫn còn chỗ, bạn hãy đăng ký trực tiếp.');
            }

            $registration ??= new Registration([
                'event_id' => $event->id,
                'user_id' => $user->id,
            ]);

            $registration->forceFill([
                'status' => 'waitlisted',
                'qr_token' => Str::random(64),
                // Thời điểm vào hàng, dùng để xếp thứ tự
                'registered_at' => now(),
                'cancelled_at' => null,
                'checked_in_at' => null,
                'checked_in_by' => null,
                'reminder_sent_at' => null,
            ])->save();

            return $registration;

        }, 3);
    }

    // Đưa người chờ lâu nhất vào các chỗ còn trống
    public function promote(Event|int $event): void
    {
        $eventId = $event instanceof Event ? $event->id : $event;

        $promoted = DB::transaction(function () use ($eventId) {

            $event = Event::whereKey($eventId)->lockForUpdate()->first();

            if (!$event ||
                $event->status !== 'published' ||
                $event->starts_at->lessThanOrEqualTo(now())) {
                return collect();
            }

            $free = $event->capacity - $this->registeredCount($event);

            if ($free <= 0) {
                return collect();
            }

            $waiting = $event->registrations()
                ->where('status', 'waitlisted')
                ->whereHas('user', fn ($q) => $q
                    ->whereNull('deleted_at')
                    ->whereNull('blocked_at'))
                ->orderBy('registered_at')
                ->orderBy('id')
                ->limit($free)
                ->lockForUpdate()
                ->get();

            foreach ($waiting as $registration) {
                $registration->forceFill([
                    // Sự kiện có phí: giữ chỗ chờ thanh toán
                    'status' => $event->isPaid() ? 'pending_payment' : 'registered',
                    'payment_expires_at' => $event->isPaid()
                        ? $event->starts_at->min(now()->addHours(config('eventhub.waitlist_payment_hours')))
                        : null,
                    'qr_token' => Str::random(64),
                    'registered_at' => now(),
                    'reminder_sent_at' => null,
                ])->save();
            }

            return $waiting;

        }, 3);

        foreach ($promoted as $registration) {
            $registration->user->notify(new WaitlistPromoted($registration));
        }
    }

    // Thứ tự trong hàng chờ, bắt đầu từ 1
    public function position(Registration $registration): int
    {
        return Registration::where('event_id', $registration->event_id)
            ->where('status', 'waitlisted')
            ->where(function ($q) use ($registration) {
                $q->where('registered_at', '<', $registration->registered_at)
                  ->orWhere(function ($same) use ($registration) {
                      $same->where('registered_at', $registration->registered_at)
                           ->where('id', '<', $registration->id);
                  });
            })
            ->count() + 1;
    }

    private function registeredCount(Event $event): int
    {
        return $event->registrations()
            ->occupying()
            ->count();
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['registration' => $message]);
    }
}
