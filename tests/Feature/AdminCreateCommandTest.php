<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCreateCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_create_command_creates_verified_admin_with_hashed_password_and_hides_password_from_output(): void
    {
        $plainPassword = 'SuperSecretAdminPassword!99';

        $this->artisan('admin:create')
            ->expectsQuestion('Nama administrator', '  Operator Desa Pepe  ')
            ->expectsQuestion('Alamat email administrator', 'Operator.Desa@Pepe.Test')
            ->expectsQuestion('Kata sandi', $plainPassword)
            ->expectsQuestion('Konfirmasi kata sandi', $plainPassword)
            ->expectsOutput('Akun administrator berhasil dibuat untuk email: operator.desa@pepe.test')
            ->doesntExpectOutputToContain($plainPassword)
            ->assertExitCode(Command::SUCCESS);

        $admin = User::query()->where('email', 'operator.desa@pepe.test')->first();

        $this->assertNotNull($admin);
        $this->assertSame('Operator Desa Pepe', $admin->name);
        $this->assertSame(UserRole::Admin->value, $admin->role);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->hasVerifiedEmail());
        $this->assertNotSame($plainPassword, $admin->password);
        $this->assertTrue(Hash::check($plainPassword, $admin->password));
    }

    public function test_created_admin_can_login_via_login_route_and_access_admin_panel(): void
    {
        $plainPassword = 'AdminPortalPassword!2026';

        $this->artisan('admin:create')
            ->expectsQuestion('Nama administrator', 'Admin Baru')
            ->expectsQuestion('Alamat email administrator', 'admin.baru@pepe.test')
            ->expectsQuestion('Kata sandi', $plainPassword)
            ->expectsQuestion('Konfirmasi kata sandi', $plainPassword)
            ->assertExitCode(Command::SUCCESS);

        $admin = User::query()->where('email', 'admin.baru@pepe.test')->first();
        $this->assertNotNull($admin);

        $loginResponse = $this->post('/login', [
            'email' => 'admin.baru@pepe.test',
            'password' => $plainPassword,
        ]);

        $loginResponse->assertRedirect(route('admin.dashboard', absolute: false));
        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')->assertOk();
    }

    public function test_non_admin_user_cannot_access_admin_panel(): void
    {
        $warga = User::factory()->warga()->create();

        $this->actingAs($warga)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admin_create_command_rejects_duplicate_email_and_preserves_existing_user_role(): void
    {
        $existingUser = User::factory()->warga()->create([
            'email' => 'warga.terdaftar@pepe.test',
        ]);

        $plainPassword = 'AnotherSecurePassword!123';

        $this->artisan('admin:create')
            ->expectsQuestion('Nama administrator', 'Admin Duplikat')
            ->expectsQuestion('Alamat email administrator', 'Warga.Terdaftar@Pepe.Test')
            ->expectsQuestion('Kata sandi', $plainPassword)
            ->expectsQuestion('Konfirmasi kata sandi', $plainPassword)
            ->expectsOutputToContain('sudah terdaftar')
            ->doesntExpectOutputToContain($plainPassword)
            ->assertExitCode(Command::FAILURE);

        $this->assertSame(1, User::query()->count());
        $this->assertSame(UserRole::Warga->value, $existingUser->fresh()?->role);
    }

    public function test_admin_create_command_rejects_mismatched_password_confirmation_and_invalid_inputs(): void
    {
        $plainPassword = 'ValidAdminPassword!123';

        $this->artisan('admin:create')
            ->expectsQuestion('Nama administrator', 'Admin Salah Konfirmasi')
            ->expectsQuestion('Alamat email administrator', 'admin.konfirmasi@pepe.test')
            ->expectsQuestion('Kata sandi', $plainPassword)
            ->expectsQuestion('Konfirmasi kata sandi', 'DifferentPassword!123')
            ->expectsOutputToContain('Konfirmasi kata sandi tidak cocok.')
            ->doesntExpectOutputToContain($plainPassword)
            ->assertExitCode(Command::FAILURE);

        $this->artisan('admin:create')
            ->expectsQuestion('Nama administrator', '')
            ->expectsQuestion('Alamat email administrator', 'bukan-email')
            ->expectsQuestion('Kata sandi', '12345')
            ->expectsQuestion('Konfirmasi kata sandi', '12345')
            ->doesntExpectOutputToContain('12345')
            ->assertExitCode(Command::FAILURE);

        $this->assertSame(0, User::query()->count());
    }

    public function test_admin_create_command_fails_safely_in_non_interactive_mode_without_creating_default_admin(): void
    {
        $this->artisan('admin:create', ['--no-interaction' => true])
            ->assertExitCode(Command::FAILURE);

        $this->assertSame(0, User::query()->count());
    }
}
