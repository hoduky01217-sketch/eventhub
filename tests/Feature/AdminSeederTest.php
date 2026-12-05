<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_admin_who_can_sign_in_and_resets_password_on_rerun(): void
    {
        config(['eventhub.admin' => ['name' => 'Quản trị', 'email' => 'Boss@Example.com', 'password' => '12345678']]);

        $this->seed(AdminSeeder::class);
        $admin = User::where('email', 'boss@example.com')->firstOrFail();
        $this->assertTrue($admin->isAdmin());

        $admin->forceFill(['password' => 'mat-khau-khac'])->save();
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('12345678', $admin->refresh()->password));
        $this->post('/login', ['email' => 'boss@example.com', 'password' => '12345678'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_refuses_to_run_without_configuration(): void
    {
        config(['eventhub.admin' => ['name' => 'x', 'email' => '', 'password' => '']]);

        $this->expectException(RuntimeException::class);
        $this->seed(AdminSeeder::class);
    }
}
