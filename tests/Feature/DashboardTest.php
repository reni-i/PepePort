<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $response = $this->get(route('dashboard'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->get(route('dashboard'));
        $response->assertOk();
    }

    public function test_admin_visiting_dashboard_is_redirected_to_admin_panel_and_non_admin_is_blocked_from_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->followingRedirects()
            ->get(route('dashboard'))
            ->assertOk();

        $this->actingAs($warga)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_unverified_admin_visiting_dashboard_is_still_sent_to_verification_notice(): void
    {
        $unverifiedAdmin = User::factory()->admin()->unverified()->create();

        $this->actingAs($unverifiedAdmin)
            ->get(route('dashboard'))
            ->assertRedirect(route('verification.notice'));
    }
}
