<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_feature_and_routes_are_disabled(): void
    {
        $this->assertFalse(Features::enabled(Features::registration()));
        $this->assertFalse(Route::has('register'));
        $this->assertFalse(Route::has('register.store'));
    }

    public function test_get_register_returns_not_found(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_post_register_returns_not_found_and_does_not_create_user(): void
    {
        $existingUser = User::factory()->create();
        $initialUserCount = User::query()->count();

        $this->post('/register', [
            'name' => 'Pengunjung Publik',
            'email' => 'publik@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertSame($initialUserCount, User::query()->count());
        $this->assertDatabaseMissing('users', [
            'email' => 'publik@example.com',
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $existingUser->id,
        ]);
    }
}
