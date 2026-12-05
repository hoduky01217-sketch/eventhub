<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.google.client_id' => 'test-id',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => route('google.callback'),
        ]);
    }

    private function fakeGoogle(string $email, string $id = 'g-1', bool $verified = true): void
    {
        $google = (new GoogleUser())
            ->setRaw(['email_verified' => $verified])
            ->map(['id' => $id, 'name' => 'Khách Google', 'email' => $email]);

        Socialite::shouldReceive('driver->user')->andReturn($google);
    }

    public function test_redirects_to_google(): void
    {
        $response = $this->get(route('google.redirect'))->assertRedirect();

        $this->assertStringStartsWith(
            'https://accounts.google.com/',
            $response->headers->get('Location')
        );
    }

    public function test_switches_to_the_callback_host_before_calling_google(): void
    {
        config(['services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback']);

        $this->get('http://localhost:8000/auth/google/redirect')
            ->assertRedirect('http://127.0.0.1:8000/auth/google/redirect');

        $location = $this->get('http://127.0.0.1:8000/auth/google/redirect')
            ->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/', $location);
    }

    public function test_button_and_routes_are_off_without_credentials(): void
    {
        $this->get('/login')->assertSee('Tiếp tục với Google');

        config(['services.google.client_id' => null]);

        $this->get('/login')->assertDontSee('Tiếp tục với Google');
        $this->get('/register')->assertDontSee('Tiếp tục với Google');
        $this->get(route('google.redirect'))->assertNotFound();
    }

    public function test_new_visitor_gets_a_verified_customer_account(): void
    {
        $this->fakeGoogle('Moi@Example.com');

        $this->get(route('google.callback', ['code' => 'x']))->assertRedirect('/dashboard');

        $user = User::where('email', 'moi@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('user', $user->role);
        $this->assertSame('g-1', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_verified_account_is_linked_and_keeps_its_password(): void
    {
        $user = User::factory()->create(['email' => 'cu@example.com']);
        $this->fakeGoogle('cu@example.com');

        $this->get(route('google.callback', ['code' => 'x']));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }

    public function test_linking_unverified_account_disables_the_old_password(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'cu@example.com']);
        $this->fakeGoogle('cu@example.com');

        $this->get(route('google.callback', ['code' => 'x']));

        $this->assertAuthenticatedAs($user);
        $this->assertFalse(Hash::check('password', $user->refresh()->password));
    }

    public function test_admin_cannot_sign_in_with_google(): void
    {
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $admin->forceFill(['role' => 'admin'])->save();
        $this->fakeGoogle('admin@example.com');

        $this->get(route('google.callback', ['code' => 'x']))->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertNull($admin->refresh()->google_id);
    }

    public function test_unverified_google_email_is_rejected(): void
    {
        $this->fakeGoogle('la@example.com', 'g-1', false);

        $this->get(route('google.callback', ['code' => 'x']))->assertSessionHasErrors('google');

        $this->assertGuest();
        $this->assertSame(0, User::count());
    }

    public function test_cancelled_or_broken_callback_returns_to_login(): void
    {
        $this->get(route('google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        Socialite::shouldReceive('driver->user')->andThrow(new \RuntimeException('hỏng'));

        $this->get(route('google.callback', ['code' => 'x']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');

        $this->assertGuest();
    }

    public function test_deleting_account_unlinks_google(): void
    {
        $this->fakeGoogle('xoa@example.com');
        $this->get(route('google.callback', ['code' => 'x']));
        $user = User::firstOrFail();
        $user->forceFill(['password' => 'password'])->save();

        $this->actingAs($user)->delete('/profile', ['password' => 'password']);

        $this->assertNull(User::withTrashed()->find($user->id)->google_id);
    }

    public function test_mail_test_command_runs(): void
    {
        $this->artisan('mail:test', ['email' => 'a@example.com'])->assertSuccessful();
    }
}
