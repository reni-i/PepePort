<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaSharedPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_receives_null_auth_user_and_preserves_shared_props(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('name')
                ->has('sidebarOpen')
                ->where('auth.user', null),
            );
    }

    public function test_warga_receives_only_allowed_user_attributes_without_sensitive_fields(): void
    {
        $warga = User::factory()->warga()->withTwoFactor()->create([
            'name' => 'Warga Pepe',
            'email' => 'warga.pepe@example.com',
        ]);

        $this->actingAs($warga)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($warga): void {
                $page->has('name')
                    ->has('sidebarOpen')
                    ->where('auth.user.id', $warga->id)
                    ->where('auth.user.name', 'Warga Pepe')
                    ->where('auth.user.email', 'warga.pepe@example.com')
                    ->where('auth.user.role', UserRole::Warga->value)
                    ->where('auth.user.email_verified_at', $warga->email_verified_at?->toJSON())
                    ->missing('auth.user.password')
                    ->missing('auth.user.remember_token')
                    ->missing('auth.user.two_factor_secret')
                    ->missing('auth.user.two_factor_recovery_codes')
                    ->missing('auth.user.two_factor_confirmed_at')
                    ->missing('auth.user.created_at')
                    ->missing('auth.user.updated_at');

                $sharedProps = $page->toArray()['props'];
                $sharedUser = $sharedProps['auth']['user'] ?? [];

                $this->assertSame(
                    ['id', 'name', 'email', 'role', 'email_verified_at'],
                    array_keys($sharedUser),
                );
            });
    }

    public function test_admin_receives_only_allowed_user_attributes_with_admin_role(): void
    {
        $admin = User::factory()->admin()->withTwoFactor()->create([
            'name' => 'Admin Desa',
            'email' => 'admin.desa@example.com',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($admin): void {
                $page->where('auth.user.id', $admin->id)
                    ->where('auth.user.name', 'Admin Desa')
                    ->where('auth.user.email', 'admin.desa@example.com')
                    ->where('auth.user.role', UserRole::Admin->value)
                    ->missing('auth.user.password')
                    ->missing('auth.user.remember_token')
                    ->missing('auth.user.two_factor_secret')
                    ->missing('auth.user.two_factor_recovery_codes')
                    ->missing('auth.user.created_at')
                    ->missing('auth.user.updated_at');

                $sharedProps = $page->toArray()['props'];
                $sharedUser = $sharedProps['auth']['user'] ?? [];

                $this->assertSame(
                    ['id', 'name', 'email', 'role', 'email_verified_at'],
                    array_keys($sharedUser),
                );
            });
    }

    public function test_unverified_user_receives_null_email_verified_at_on_profile_settings(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.id', $user->id)
                ->where('auth.user.role', UserRole::Warga->value)
                ->where('auth.user.email_verified_at', null),
            );
    }
}
