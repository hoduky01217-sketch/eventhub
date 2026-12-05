<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Review;
use App\Models\User;
use App\Notifications\EventCancelled;
use App\Notifications\WaitlistPromoted;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class ExtrasTest extends TestCase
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
            'capacity' => 1,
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

    private function waitlisted(Event $event, User $user): ?Registration
    {
        return Registration::where('event_id', $event->id)->where('user_id', $user->id)->first();
    }

    public function test_waitlist_is_promoted_in_order_when_a_seat_frees_up(): void
    {
        Notification::fake();
        $event = $this->makeEvent();
        $holder = $this->makeRegistration($event);
        [$first, $second] = [$this->makeUser(), $this->makeUser()];

        $this->actingAs($first)->get(route('events.show', $event->slug))->assertSee('Vào danh sách chờ');
        $this->actingAs($first)->post(route('registrations.waitlist', $event))->assertSessionHasNoErrors();
        $this->travel(1)->minutes();
        $this->actingAs($second)->post(route('registrations.waitlist', $event))->assertSessionHasNoErrors();

        $this->actingAs($second)->get(route('events.show', $event->slug))->assertSee('Thứ tự của bạn: 2');
        $this->actingAs($second)->get(route('registrations.index'))->assertSee('Danh sách chờ');
        $this->actingAs($second)->get(route('tickets.show', $this->waitlisted($event, $second)))
            ->assertRedirect(route('registrations.index'));

        $oldToken = $this->waitlisted($event, $first)->qr_token;
        $this->actingAs($holder->user)->delete(route('registrations.destroy', $holder));

        $promoted = $this->waitlisted($event, $first);
        $this->assertSame('registered', $promoted->status);
        $this->assertNotSame($oldToken, $promoted->qr_token);
        $this->assertSame('waitlisted', $this->waitlisted($event, $second)->status);
        Notification::assertSentTo($first, WaitlistPromoted::class);
        Notification::assertNotSentTo($second, WaitlistPromoted::class);
    }

    public function test_waitlist_rules(): void
    {
        Notification::fake();
        $open = $this->makeEvent(['capacity' => 5]);
        $full = $this->makeEvent();
        $this->makeRegistration($full);
        $user = $this->makeUser();

        // Còn chỗ thì không vào hàng chờ
        $this->actingAs($user)->post(route('registrations.waitlist', $open))
            ->assertSessionHasErrors('registration');

        $this->actingAs($user)->post(route('registrations.waitlist', $full));
        $this->actingAs($user)->post(route('registrations.waitlist', $full))
            ->assertSessionHasErrors('registration');

        // Tự rời hàng chờ
        $this->actingAs($user)->delete(route('registrations.destroy', $this->waitlisted($full, $user)))
            ->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $this->waitlisted($full, $user)->status);
    }

    public function test_newcomer_cannot_jump_the_queue(): void
    {
        Notification::fake();
        $event = $this->makeEvent();
        $waiting = $this->makeRegistration($event, null, ['status' => 'waitlisted']);

        $this->actingAs($this->makeUser())->post(route('registrations.store', $event))
            ->assertSessionHasErrors('registration');

        $this->assertSame('registered', $waiting->refresh()->status);
    }

    public function test_raising_capacity_or_deleting_account_promotes_and_cancelling_notifies(): void
    {
        Notification::fake();
        $event = $this->makeEvent();
        $holder = $this->makeRegistration($event);
        $a = $this->makeRegistration($event, null, ['status' => 'waitlisted', 'registered_at' => now()->subHour()]);
        $b = $this->makeRegistration($event, null, ['status' => 'waitlisted']);

        $this->actingAs($holder->user)->delete('/profile', ['password' => 'password']);
        $this->assertSame('registered', $a->refresh()->status);

        $admin = $this->makeUser('admin');
        $form = [
            'category_id' => $event->category_id, 'title' => $event->title,
            'description' => 'Mô tả', 'location' => 'Hà Nội',
            'starts_at' => $event->starts_at->format('Y-m-d H:i:s'),
            'ends_at' => $event->ends_at->format('Y-m-d H:i:s'),
            'registration_deadline' => $event->registration_deadline->format('Y-m-d H:i:s'),
            'capacity' => 2, 'status' => 'published',
        ];
        $this->actingAs($admin)->put(route('admin.events.update', $event), $form)->assertSessionHasNoErrors();
        $this->assertSame('registered', $b->refresh()->status);

        $c = $this->makeRegistration($event, null, ['status' => 'waitlisted']);
        $this->actingAs($admin)->get(route('admin.events.registrations', ['event' => $event, 'status' => 'waitlisted']))
            ->assertOk()->assertSee($c->user->email)->assertDontSee($b->user->email);
        $this->actingAs($admin)->get(route('admin.dashboard'));

        $this->actingAs($admin)->put(route('admin.events.update', $event), ['status' => 'cancelled'] + $form);
        Notification::assertSentTo($c->user, EventCancelled::class);
    }

    public function test_staff_can_check_in_but_cannot_use_admin_pages(): void
    {
        $event = $this->makeEvent(['starts_at' => now()->addMinutes(30), 'capacity' => 5]);
        $staff = $this->makeUser('staff');
        $registration = $this->makeRegistration($event, $this->makeUser('user', ['name' => 'Lê Cường']));
        $other = $this->makeRegistration($event);

        $this->actingAs($staff)->get('/dashboard')->assertRedirect(route('admin.checkin.index'));
        $this->actingAs($staff)->get(route('admin.checkin.index', ['event_id' => $event->id, 'q' => 'Cường']))
            ->assertOk()->assertSee('Lê Cường')->assertDontSee($other->user->email);

        $this->actingAs($staff)->post(route('admin.checkin.manual', [$event, $registration]))
            ->assertSessionHasNoErrors();
        $this->assertSame($staff->id, (int) $registration->refresh()->checked_in_by);

        $this->actingAs($staff)->postJson(route('admin.checkin.store'), ['token' => $other->qr_token])->assertOk();

        foreach (['admin.dashboard', 'admin.users.index', 'admin.events.index'] as $route) {
            $this->actingAs($staff)->get(route($route))->assertForbidden();
        }
        $this->actingAs($staff)->get(route('admin.events.registrations.export', $event))->assertForbidden();
        $this->actingAs($staff)->get(route('home'))->assertOk();
        $this->actingAs($staff)->get('/profile')->assertOk();

        $this->actingAs($this->makeUser())->get(route('admin.checkin.index'))->assertForbidden();
    }

    public function test_admin_manages_roles_but_not_their_own(): void
    {
        $admin = $this->makeUser('admin');
        $plain = $this->makeUser();
        $busy = $this->makeRegistration($this->makeEvent())->user;

        $this->actingAs($admin)->get(route('admin.users.index', ['q' => $plain->email]))
            ->assertOk()->assertSee($plain->email)->assertDontSee($busy->email);

        $this->actingAs($admin)->patch(route('admin.users.role', $plain), ['role' => 'staff'])
            ->assertSessionHasNoErrors();
        $this->assertSame('staff', $plain->refresh()->role);

        $this->actingAs($admin)->patch(route('admin.users.role', $plain), ['role' => 'root'])
            ->assertSessionHasErrors('role');
        $this->actingAs($admin)->patch(route('admin.users.role', $busy), ['role' => 'staff'])
            ->assertSessionHasErrors('role');
        $this->actingAs($admin)->patch(route('admin.users.role', $admin), ['role' => 'user'])
            ->assertSessionHasErrors('role');
        $this->actingAs($admin)->patch(route('admin.users.block', $admin))
            ->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->refresh()->role);
        $this->assertFalse($admin->isBlocked());

        $this->actingAs($plain)->patch(route('admin.users.role', $busy), ['role' => 'admin'])->assertForbidden();
    }

    public function test_blocked_account_is_logged_out_and_cannot_sign_in(): void
    {
        $user = $this->makeUser();
        $this->actingAs($this->makeUser('admin'))->patch(route('admin.users.block', $user));
        $this->assertTrue($user->refresh()->isBlocked());

        $this->actingAs($user)->get('/profile')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_only_attendees_can_review_after_the_event(): void
    {
        $ended = $this->makeEvent(['starts_at' => now()->subDay(), 'capacity' => 5]);
        $attendee = $this->makeRegistration($ended, null, ['checked_in_at' => now()->subDay()])->user;
        $absent = $this->makeRegistration($ended)->user;
        $upcoming = $this->makeEvent();
        $early = $this->makeRegistration($upcoming, null, ['checked_in_at' => now()])->user;

        $this->actingAs($absent)->post(route('reviews.store', $ended), ['rating' => 5])->assertForbidden();
        $this->actingAs($early)->post(route('reviews.store', $upcoming), ['rating' => 5])->assertForbidden();

        $this->actingAs($attendee)->post(route('reviews.store', $ended), ['rating' => 6])
            ->assertSessionHasErrors('rating');
        $this->actingAs($attendee)->post(route('reviews.store', $ended), ['rating' => 3, 'comment' => '<script>x</script>']);
        $this->actingAs($attendee)->post(route('reviews.store', $ended), ['rating' => 4, 'comment' => 'Rất hay']);

        $this->assertSame(1, Review::count());
        $this->actingAs($absent)->get(route('events.show', $ended->slug))
            ->assertOk()->assertSee('Rất hay')->assertSee('★ 4.0');

        $this->actingAs($absent)->delete(route('reviews.destroy', Review::first()))->assertForbidden();
        $this->actingAs($this->makeUser('admin'))->delete(route('reviews.destroy', Review::first()));
        $this->assertSame(0, Review::count());
    }

    public function test_calendar_link_uses_utc_and_appears_on_ticket(): void
    {
        config(['app.timezone' => 'Asia/Ho_Chi_Minh']);
        $startsAt = now('Asia/Ho_Chi_Minh')->addWeek()->setTime(8, 0);
        $event = $this->makeEvent(['starts_at' => $startsAt]);
        $registration = $this->makeRegistration($event);

        parse_str(parse_url($event->googleCalendarUrl(), PHP_URL_QUERY), $query);
        $this->assertStringContainsString(
            $startsAt->copy()->utc()->format('Ymd\\T010000\\Z'),
            $query['dates']
        );

        $this->actingAs($registration->user)->get(route('tickets.show', $registration))
            ->assertOk()->assertSee('Thêm vào Google Calendar')->assertSee('Lưu PDF');
    }

    public function test_demo_seeder_can_run_twice_and_pages_render(): void
    {
        $this->seed(DemoSeeder::class);
        $counts = [User::count(), Event::count(), Registration::count(), Review::count()];
        $this->seed(DemoSeeder::class);

        $this->assertSame($counts, [User::count(), Event::count(), Registration::count(), Review::count()]);

        $an = User::where('email', 'an@eventhub.test')->firstOrFail();
        $this->actingAs($an)->get(route('home'))->assertOk()->assertSee('Workshop sắp diễn ra');
        $this->actingAs($an)->get(route('registrations.index'))->assertOk()->assertSee('Đánh giá');

        foreach (Event::all() as $event) {
            $this->actingAs($an)->get(route('events.show', $event->slug))->assertOk();
        }

        $admin = User::where('role', 'admin')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Quản lý người dùng');
    }
}
