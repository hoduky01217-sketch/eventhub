<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PriorityFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function makeEvent(User $admin): Event
    {
        $category = Category::create(['name' => 'Workshop', 'slug' => 'workshop']);

        $event = new Event([
            'category_id' => $category->id,
            'title' => 'Sự kiện thử',
            'slug' => 'su-kien-thu',
            'description' => 'Mô tả',
            'location' => 'Hà Nội',
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(2),
            'registration_deadline' => now()->addDays(6),
            'capacity' => 10,
            'status' => 'published',
        ]);
        $event->created_by = $admin->id;
        $event->save();

        return $event;
    }

    private function makeRegistration(Event $event, User $user): Registration
    {
        return Registration::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'status' => 'registered',
            'qr_token' => Str::random(64),
            'registered_at' => now(),
        ]);
    }

    public function test_ticket_page_shows_exactly_one_status_in_each_state(): void
    {
        $admin = $this->makeAdmin();
        $event = $this->makeEvent($admin);
        $user = User::factory()->create()->refresh();
        $registration = $this->makeRegistration($event, $user);
        $url = route('tickets.show', $registration);

        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Chưa check-in')
            ->assertSee($registration->qr_token)
            ->assertDontSee('Đã check-in lúc');

        $event->update(['status' => 'cancelled']);

        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Sự kiện đã bị hủy')
            ->assertDontSee('Chưa check-in');

        $registration->forceFill(['checked_in_at' => now()])->save();

        $this->actingAs($user)->get($url)
            ->assertOk()
            ->assertSee('Đã check-in lúc')
            ->assertDontSee('Sự kiện đã bị hủy');
    }

    public function test_user_can_reach_ticket_from_my_events_and_event_page(): void
    {
        $event = $this->makeEvent($this->makeAdmin());
        $user = User::factory()->create()->refresh();
        $registration = $this->makeRegistration($event, $user);
        $url = route('tickets.show', $registration);

        $this->actingAs($user)->get(route('registrations.index'))->assertSee($url);
        $this->actingAs($user)->get(route('events.show', $event->slug))->assertSee($url);

        $registration->forceFill(['status' => 'cancelled'])->save();

        $this->actingAs($user)->get(route('registrations.index'))->assertDontSee($url);
        $this->actingAs($user)->get(route('events.show', $event->slug))->assertDontSee($url);
    }

    public function test_account_that_created_events_cannot_be_deleted(): void
    {
        $admin = $this->makeAdmin();
        $this->makeEvent($admin);

        $this->actingAs($admin)
            ->from('/profile')
            ->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh());
    }

    public function test_admin_preview_page_is_gone(): void
    {
        $this->get('/admin-preview')->assertNotFound();
        $this->assertFileDoesNotExist(public_path('admin-dashboard-preview.html'));
    }
}
