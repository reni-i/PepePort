<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_model_and_factory_handle_roles_and_unknown_legacy_values_safely(): void
    {
        $unsavedUser = new User;
        $this->assertSame(UserRole::Warga->value, $unsavedUser->role);
        $this->assertTrue($unsavedUser->isWarga());
        $this->assertFalse($unsavedUser->isAdmin());

        $massAssignedUser = User::create([
            'name' => 'Mass Assigned',
            'email' => 'mass@example.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
        $this->assertSame(UserRole::Warga->value, $massAssignedUser->fresh()?->role);

        $defaultFactoryUser = User::factory()->create();
        $warga = User::factory()->warga()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue($defaultFactoryUser->isWarga());
        $this->assertFalse($defaultFactoryUser->isAdmin());
        $this->assertTrue($warga->isWarga());
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isWarga());
        $this->assertTrue($admin->hasRole(UserRole::Warga, UserRole::Admin));
        $this->assertTrue($admin->hasRole('ADMIN'));

        DB::table('users')
            ->where('id', $warga->id)
            ->update(['role' => 'legacy_unknown_role']);

        $legacyUser = $warga->fresh();
        $this->assertNotNull($legacyUser);
        $this->assertSame('legacy_unknown_role', $legacyUser->role);
        $this->assertNull($legacyUser->resolvedRole());
        $this->assertFalse($legacyUser->isAdmin());
        $this->assertFalse($legacyUser->isWarga());
        $this->assertFalse($legacyUser->hasRole(UserRole::Admin, UserRole::Warga));
    }

    public function test_registration_always_assigns_warga_and_ignores_role_payload(): void
    {
        $this->skipUnlessFortifyHas(Features::registration());

        $response = $this->post(route('register.store'), [
            'name' => 'Warga Baru',
            'email' => 'warga.baru@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::query()->where('email', 'warga.baru@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(UserRole::Warga->value, $user->role);
        $this->assertTrue($user->isWarga());
        $this->assertFalse($user->isAdmin());
    }

    public function test_profile_update_cannot_escalate_or_alter_user_role(): void
    {
        $warga = User::factory()->warga()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($warga)
            ->patch(route('profile.update'), [
                'name' => 'Warga Diperbarui',
                'email' => $warga->email,
                'role' => 'admin',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue($warga->fresh()?->isWarga());

        $this->actingAs($admin)
            ->patch(route('profile.update'), [
                'name' => 'Admin Diperbarui',
                'email' => $admin->email,
                'role' => 'warga',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue($admin->fresh()?->isAdmin());
    }

    public function test_admin_dashboard_route_enforces_auth_verified_and_admin_role(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));

        $unverifiedAdmin = User::factory()->admin()->unverified()->create();
        $this->actingAs($unverifiedAdmin)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('verification.notice'));

        $warga = User::factory()->warga()->create();
        $this->actingAs($warga)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        DB::table('users')
            ->where('id', $warga->id)
            ->update(['role' => 'unknown_role']);
        $legacyUser = $warga->fresh();
        $this->assertNotNull($legacyUser);

        $this->actingAs($legacyUser)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/dashboard'));
    }

    public function test_role_middleware_supports_multiple_roles_and_blocks_guests_directly(): void
    {
        Route::middleware('role:admin,warga')->get('/_test/multi-role', fn () => response('ok'));

        $this->get('/_test/multi-role')
            ->assertRedirect(route('login'));

        $warga = User::factory()->warga()->create();
        $this->actingAs($warga)
            ->get('/_test/multi-role')
            ->assertOk();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get('/_test/multi-role')
            ->assertOk();

        DB::table('users')
            ->where('id', $warga->id)
            ->update(['role' => 'tamu_tidak_valid']);
        $invalidRoleUser = $warga->fresh();
        $this->assertNotNull($invalidRoleUser);

        $this->actingAs($invalidRoleUser)
            ->get('/_test/multi-role')
            ->assertForbidden();
    }

    public function test_shared_dashboard_and_settings_remain_accessible_for_both_warga_and_admin(): void
    {
        $warga = User::factory()->warga()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($warga)->get(route('dashboard'))->assertOk();
        $this->actingAs($warga)->get(route('profile.edit'))->assertOk();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->get(route('profile.edit'))->assertOk();
    }

    public function test_inertia_requests_and_partial_reloads_to_admin_are_blocked_for_guest_and_warga(): void
    {
        $inertiaVersion = (string) (app(HandleInertiaRequests::class)->version(request()) ?? '');

        $inertiaHeaders = [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $inertiaVersion,
        ];

        $partialReloadHeaders = [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $inertiaVersion,
            'X-Inertia-Partial-Component' => 'admin/dashboard',
            'X-Inertia-Partial-Data' => 'auth',
        ];

        $this->withHeaders($inertiaHeaders)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertDontSee('admin/dashboard');

        $this->withHeaders($partialReloadHeaders)
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertDontSee('admin/dashboard');

        $warga = User::factory()->warga()->create();

        $this->actingAs($warga)
            ->withHeaders($inertiaHeaders)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertDontSee('admin/dashboard')
            ->assertDontSee('Panel Admin PepePort');

        $this->actingAs($warga)
            ->withHeaders($partialReloadHeaders)
            ->get(route('admin.dashboard'))
            ->assertForbidden()
            ->assertDontSee('admin/dashboard')
            ->assertDontSee('Panel Admin PepePort');

        $staleInertiaResponse = $this->actingAs($warga)
            ->withHeaders([
                'X-Inertia' => 'true',
                'X-Inertia-Partial-Component' => 'admin/dashboard',
                'X-Inertia-Partial-Data' => 'auth',
            ])
            ->get(route('admin.dashboard'));

        $this->assertContains($staleInertiaResponse->status(), [403, 409]);
        $staleInertiaResponse
            ->assertDontSee('admin/dashboard')
            ->assertDontSee('Panel Admin PepePort');
    }

    public function test_json_requests_to_admin_return_401_for_guest_and_403_for_warga(): void
    {
        $this->getJson(route('admin.dashboard'))
            ->assertUnauthorized();

        $warga = User::factory()->warga()->create();

        $this->actingAs($warga)
            ->getJson(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_standalone_role_middleware_blocks_guests_and_empty_role_parameter_fails_closed(): void
    {
        Route::middleware(['web', 'role:admin'])->get('/_test/standalone-admin', fn () => response('ok'));
        Route::middleware(['web', 'role'])->get('/_test/empty-role-param', fn () => response('ok'));

        $this->get('/_test/standalone-admin')
            ->assertRedirect(route('login'));

        $this->getJson('/_test/standalone-admin')
            ->assertUnauthorized();

        $warga = User::factory()->warga()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($warga)
            ->get('/_test/standalone-admin')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/_test/standalone-admin')
            ->assertOk();

        $this->actingAs($warga)
            ->get('/_test/empty-role-param')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/_test/empty-role-param')
            ->assertForbidden();
    }

    public function test_empty_and_whitespace_database_role_values_are_denied_admin_access(): void
    {
        $emptyRoleUser = User::factory()->warga()->create();
        $whitespaceRoleUser = User::factory()->warga()->create();

        DB::table('users')
            ->where('id', $emptyRoleUser->id)
            ->update(['role' => '']);

        DB::table('users')
            ->where('id', $whitespaceRoleUser->id)
            ->update(['role' => '   ']);

        foreach ([$emptyRoleUser->fresh(), $whitespaceRoleUser->fresh()] as $corruptedUser) {
            $this->assertNotNull($corruptedUser);
            $this->assertNull($corruptedUser->resolvedRole());
            $this->assertFalse($corruptedUser->isAdmin());
            $this->assertFalse($corruptedUser->isWarga());
            $this->assertFalse($corruptedUser->hasRole(UserRole::Admin));
            $this->assertFalse($corruptedUser->hasRole(UserRole::Warga));

            $this->actingAs($corruptedUser)
                ->get(route('admin.dashboard'))
                ->assertForbidden();
        }
    }

    public function test_existing_user_cannot_escalate_role_via_fill_or_update(): void
    {
        $warga = User::factory()->warga()->create();

        $warga->fill([
            'name' => 'Nama Diubah Fill',
            'role' => 'admin',
        ])->save();

        $afterFill = $warga->fresh();
        $this->assertNotNull($afterFill);
        $this->assertSame('Nama Diubah Fill', $afterFill->name);
        $this->assertSame(UserRole::Warga->value, $afterFill->role);
        $this->assertTrue($afterFill->isWarga());
        $this->assertFalse($afterFill->isAdmin());

        $afterFill->update([
            'name' => 'Nama Diubah Update',
            'role' => 'admin',
        ]);

        $afterUpdate = $afterFill->fresh();
        $this->assertNotNull($afterUpdate);
        $this->assertSame('Nama Diubah Update', $afterUpdate->name);
        $this->assertSame(UserRole::Warga->value, $afterUpdate->role);
        $this->assertTrue($afterUpdate->isWarga());
        $this->assertFalse($afterUpdate->isAdmin());
    }

    public function test_password_update_cannot_escalate_or_alter_user_role(): void
    {
        $warga = User::factory()->warga()->create();

        $response = $this
            ->actingAs($warga)
            ->from(route('security.edit'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
                'role' => 'admin',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('security.edit'));

        $fresh = $warga->fresh();
        $this->assertNotNull($fresh);
        $this->assertTrue(Hash::check('new-password-123', $fresh->password));
        $this->assertSame(UserRole::Warga->value, $fresh->role);
        $this->assertTrue($fresh->isWarga());
        $this->assertFalse($fresh->isAdmin());
    }

    public function test_demoted_admin_loses_admin_access_immediately_on_next_request(): void
    {
        $user = User::factory()->admin()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard', absolute: false));

        $this->get(route('admin.dashboard'))
            ->assertOk();

        DB::table('users')
            ->where('id', $user->id)
            ->update(['role' => UserRole::Warga->value]);

        auth()->forgetGuards();

        $this->get(route('admin.dashboard'))
            ->assertForbidden();
    }
}
