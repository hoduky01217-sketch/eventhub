<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\EventCancelled;
use App\Notifications\EventReminder;
use App\Notifications\RegistrationCancelledByAdmin;
use App\Notifications\RegistrationConfirmed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class UpgradeTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'user', array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    private function makeEvent(array $attributes = []): Event
    {
        $category = Category::firstOrCreate(['slug' => 'workshop'], ['name' => 'Workshop']);
        $startsAt = $attributes['starts_at'] ?? now()->addWeek();

        $event = new Event(array_merge([
            'category_id' => $category->id,
            'title' => 'Sự kiện thử',
            'slug' => 'su-kien-' . Str::random(8),
            'description' => 'Mô tả',
            'location' => 'Hà Nội',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
            'registration_deadline' => $startsAt->copy()->subHour(),
            'capacity' => 10,
            'status' => 'published',
        ], $attributes));
        $event->created_by = $this->makeUser('admin')->id;
        $event->save();

        return $event;
    }

    private function makeRegistration(Event $event, ?User $user = null, array $attributes = []): Registration
    {
        $registration = Registration::create([
            'event_id' => $event->id,
            'user_id' => ($user ?? $this->makeUser())->id,
            'status' => 'registered',
            'qr_token' => Str::random(64),
            'registered_at' => now(),
        ]);
        $registration->forceFill($attributes)->save();

        return $registration;
    }

    private function eventForm(Event $event, array $changes = []): array
    {
        return array_merge([
            'category_id' => $event->category_id,
            'title' => $event->title,
            'description' => $event->description,
            'location' => $event->location,
            'starts_at' => $event->starts_at->format('Y-m-d H:i:s'),
            'ends_at' => $event->ends_at->format('Y-m-d H:i:s'),
            'registration_deadline' => $event->registration_deadline->format('Y-m-d H:i:s'),
            'capacity' => $event->capacity,
            'status' => $event->status,
        ], $changes);
    }

    public function test_registering_sends_confirmation_email(): void
    {
        Notification::fake();
        $event = $this->makeEvent();
        $user = $this->makeUser();

        $this->actingAs($user)
            ->post(route('registrations.store', $event))
            ->assertRedirect(route('registrations.index'));

        Notification::assertSentTo($user, RegistrationConfirmed::class);
    }

    public function test_unverified_user_is_blocked_only_when_setting_is_on(): void
    {
        Notification::fake();
        $event = $this->makeEvent();
        $user = $this->makeUser('user', ['email_verified_at' => null]);

        config(['eventhub.require_verified_email' => true]);
        $this->actingAs($user)
            ->post(route('registrations.store', $event))
            ->assertRedirect(route('verification.notice'));
        $this->assertSame(0, Registration::count());

        config(['eventhub.require_verified_email' => false]);
        $this->actingAs($user)->post(route('registrations.store', $event));
        $this->assertSame(1, Registration::count());
    }

    public function test_cancelling_event_notifies_active_registrants_once(): void
    {
        Notification::fake();
        $event = $this->makeEvent();
        $admin = $this->makeUser('admin');
        $active = $this->makeRegistration($event);
        $cancelled = $this->makeRegistration($event, null, ['status' => 'cancelled']);

        $form = $this->eventForm($event, ['status' => 'cancelled']);
        $this->actingAs($admin)->put(route('admin.events.update', $event), $form)
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->put(route('admin.events.update', $event), $form);

        Notification::assertSentToTimes($active->user, EventCancelled::class, 1);
        Notification::assertNotSentTo($cancelled->user, EventCancelled::class);

        $this->actingAs($active->user)->get(route('registrations.index'))
            ->assertSee('Sự kiện đã bị hủy')
            ->assertDontSee(route('tickets.show', $active));
    }

    public function test_reminders_are_sent_once_and_again_after_reschedule(): void
    {
        Notification::fake();
        $soon = $this->makeEvent(['starts_at' => now()->addHours(5)]);
        $later = $this->makeEvent(['starts_at' => now()->addDays(5)]);
        $due = $this->makeRegistration($soon);
        $notDue = $this->makeRegistration($later);

        $this->artisan('events:send-reminders')->assertSuccessful();
        $this->artisan('events:send-reminders')->assertSuccessful();

        Notification::assertSentToTimes($due->user, EventReminder::class, 1);
        Notification::assertNotSentTo($notDue->user, EventReminder::class);

        $newStart = now()->addHours(10);
        $this->actingAs($this->makeUser('admin'))->put(
            route('admin.events.update', $soon),
            $this->eventForm($soon, [
                'starts_at' => $newStart->format('Y-m-d H:i:s'),
                'ends_at' => $newStart->copy()->addHour()->format('Y-m-d H:i:s'),
            ])
        )->assertSessionHasNoErrors();

        $this->assertNull($due->refresh()->reminder_sent_at);
    }

    public function test_check_in_rejects_ticket_from_another_event(): void
    {
        $event = $this->makeEvent(['starts_at' => now()->addMinutes(30)]);
        $other = $this->makeEvent(['starts_at' => now()->addMinutes(30)]);
        $registration = $this->makeRegistration($event);
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->postJson(route('admin.checkin.store'), [
            'token' => $registration->qr_token,
            'event_id' => $other->id,
        ])->assertStatus(422);
        $this->assertNull($registration->refresh()->checked_in_at);

        $this->actingAs($admin)->postJson(route('admin.checkin.store'), [
            'token' => $registration->qr_token,
            'event_id' => $event->id,
        ])->assertOk();
        $this->assertNotNull($registration->refresh()->checked_in_at);

        $this->actingAs($admin)
            ->get(route('admin.checkin.index', ['event_id' => $event->id]))
            ->assertOk()
            ->assertSee('trên 1 vé còn hiệu lực');
        $this->actingAs($admin)->get(route('admin.checkin.index'))->assertOk();
    }

    public function test_admin_can_search_check_in_and_cancel_participants(): void
    {
        Notification::fake();
        $event = $this->makeEvent(['starts_at' => now()->addMinutes(30)]);
        $admin = $this->makeUser('admin');
        $an = $this->makeRegistration($event, $this->makeUser('user', ['name' => 'Nguyễn An', 'email' => 'an@example.com']));
        $binh = $this->makeRegistration($event, $this->makeUser('user', ['name' => 'Trần Bình', 'email' => 'binh@example.com']));

        $this->actingAs($admin)
            ->get(route('admin.events.registrations', ['event' => $event, 'q' => 'binh@']))
            ->assertOk()
            ->assertSee('Trần Bình')
            ->assertDontSee('Nguyễn An');

        $this->actingAs($admin)
            ->post(route('admin.events.registrations.check-in', [$event, $an]))
            ->assertSessionHasNoErrors();
        $this->assertSame($admin->id, (int) $an->refresh()->checked_in_by);

        // Đã check-in thì không hủy được
        $this->actingAs($admin)
            ->delete(route('admin.events.registrations.cancel', [$event, $an]))
            ->assertSessionHasErrors('registration');

        $this->actingAs($admin)
            ->delete(route('admin.events.registrations.cancel', [$event, $binh]))
            ->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $binh->refresh()->status);
        Notification::assertSentTo($binh->user, RegistrationCancelledByAdmin::class);
    }

    public function test_participant_actions_are_admin_only_and_scoped_to_event(): void
    {
        $event = $this->makeEvent();
        $other = $this->makeEvent();
        $registration = $this->makeRegistration($event);

        $this->actingAs($registration->user)
            ->delete(route('admin.events.registrations.cancel', [$event, $registration]))
            ->assertForbidden();
        $this->actingAs($registration->user)
            ->get(route('admin.events.registrations.export', $event))
            ->assertForbidden();

        $this->actingAs($this->makeUser('admin'))
            ->delete(route('admin.events.registrations.cancel', [$other, $registration]))
            ->assertNotFound();

        $this->assertSame('registered', $registration->refresh()->status);
    }

    public function test_export_respects_filter_and_neutralises_formulas(): void
    {
        $event = $this->makeEvent();
        $this->makeRegistration($event, $this->makeUser('user', ['name' => '=HYPERLINK("x")']));
        $this->makeRegistration($event, $this->makeUser('user', ['name' => 'Người đã hủy']), ['status' => 'cancelled']);

        $csv = $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.events.registrations.export', ['event' => $event, 'status' => 'registered']))
            ->assertOk()
            ->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('Người đã hủy', $csv);
    }

    public function test_deleting_account_anonymises_and_keeps_history(): void
    {
        $user = $this->makeUser('user', ['email' => 'cu@example.com']);
        $upcoming = $this->makeRegistration($this->makeEvent(), $user);
        $attended = $this->makeRegistration(
            $this->makeEvent(['starts_at' => now()->subDay()]),
            $user,
            ['checked_in_at' => now()->subDay()]
        );

        $this->actingAs($user)->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertSoftDeleted($user);
        $this->assertSame('cancelled', $upcoming->refresh()->status);
        $this->assertSame('registered', $attended->refresh()->status);
        $this->assertSame('Tài khoản đã xóa', $attended->user->name);
        $this->assertDatabaseMissing('users', ['email' => 'cu@example.com']);

        // Email cũ dùng lại được
        $this->post('/register', [
            'name' => 'Mới', 'email' => 'cu@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasNoErrors();

        // Trang admin vẫn hiển thị lịch sử
        $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.events.registrations', $attended->event))
            ->assertOk()
            ->assertSee('Tài khoản đã xóa');
        $this->actingAs($this->makeUser('admin'))->get(route('admin.dashboard'));
    }

    public function test_emails_render_in_vietnamese(): void
    {
        app()->setLocale('vi');
        $registration = $this->makeRegistration($this->makeEvent());
        $user = $registration->user;

        foreach ([
            new RegistrationConfirmed($registration),
            new EventReminder($registration),
            new EventCancelled($registration->event),
            new RegistrationCancelledByAdmin($registration->event),
        ] as $notification) {
            $html = (string) $notification->toMail($user)->render();

            $this->assertStringContainsString('Sự kiện thử', $html);
            $this->assertStringContainsString('Trân trọng', $html);
        }
    }

    public function test_vietnamese_translations_are_complete(): void
    {
        foreach (['auth', 'passwords', 'pagination', 'validation'] as $file) {
            $english = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php");
            $vietnamese = require lang_path("vi/{$file}.php");
            unset($english['custom'], $english['attributes']);

            $missing = array_diff(array_keys(Arr::dot($english)), array_keys(Arr::dot($vietnamese)));
            $this->assertSame([], array_values($missing), $file);
        }

        app()->setLocale('vi');
        $this->post('/login', ['email' => 'khong@co.vn', 'password' => 'sai'])
            ->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);
    }
}
