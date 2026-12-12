<?php

namespace Tests\Feature;

use App\Enums\PotentialActivityStatus;
use App\Enums\PotentialSourceType;
use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Services\PepeBot\VillageKnowledgeRepository;
use App\Services\Portal\PublicVillageProfileService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class VillageVerificationAndRestoreHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_verify_and_unverify_official_with_valid_name_and_active_status(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $official = VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'name' => 'H. Ahmad Fauzi',
            'role_title' => 'Kepala Desa',
            'category' => VillageOfficial::CATEGORY_LEADERSHIP,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.officials.verify', $official))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $verified = $official->fresh();
        $this->assertNotNull($verified);
        $this->assertTrue($verified->is_verified);
        $this->assertSame($admin->id, $verified->verified_by);
        $this->assertNotNull($verified->verified_at);
        $this->assertTrue($verified->isPubliclyEligible());

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.officials.unverify', $official))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $unverified = $official->fresh();
        $this->assertNotNull($unverified);
        $this->assertFalse($unverified->is_verified);
        $this->assertNull($unverified->verified_by);
        $this->assertNull($unverified->verified_at);
        $this->assertFalse($unverified->isPubliclyEligible());
    }

    #[TestWith([null])]
    #[TestWith([''])]
    #[TestWith(['   '])]
    public function test_admin_cannot_verify_official_when_name_is_null_or_whitespace(?string $invalidName): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $official = VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'name' => $invalidName,
            'role_title' => 'Kepala Desa',
            'category' => VillageOfficial::CATEGORY_LEADERSHIP,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.officials.verify', $official))
            ->assertRedirect()
            ->assertSessionHasErrors('name');

        $fresh = $official->fresh();
        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_verified);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
    }

    public function test_admin_cannot_verify_inactive_official(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $official = VillageOfficial::factory()->inactive()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Siti Aminah',
            'role_title' => 'Sekretaris Desa',
            'category' => VillageOfficial::CATEGORY_SECRETARIAT,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.officials.verify', $official))
            ->assertRedirect()
            ->assertSessionHasErrors('is_active');

        $fresh = $official->fresh();
        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_verified);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
    }

    public function test_non_admin_cannot_verify_or_restore_official_or_potential(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $official = VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Budi Santoso',
        ]);
        $potential = VillagePotential::factory()->create([
            'village_profile_id' => $profile->id,
            'data_year' => 2025,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
        ]);

        $this->actingAs($warga)
            ->patch(route('admin.portal-settings.officials.verify', $official))
            ->assertForbidden();
        $this->actingAs($warga)
            ->patch(route('admin.portal-settings.potentials.verify', $potential))
            ->assertForbidden();

        $official->delete();
        $potential->delete();

        $this->actingAs($warga)
            ->post(route('admin.portal-settings.officials.restore', $official))
            ->assertForbidden();
        $this->actingAs($warga)
            ->post(route('admin.portal-settings.potentials.restore', $potential))
            ->assertForbidden();

        $this->assertFalse((bool) $official->fresh()?->is_verified);
        $this->assertFalse((bool) $potential->fresh()?->is_verified);
    }

    public function test_restored_official_becomes_inactive_unverified_and_excluded_from_public_payload(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $official = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Pejabat Terpulihkan',
            'role_title' => 'Kasi Pemerintahan',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.portal-settings.officials.destroy', $official))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.portal-settings.officials.restore', $official))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $restored = $official->fresh();
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
        $this->assertFalse($restored->is_active);
        $this->assertFalse($restored->is_verified);
        $this->assertNull($restored->verified_by);
        $this->assertNull($restored->verified_at);
        $this->assertFalse($restored->isPubliclyEligible());

        $publicProps = app(PublicVillageProfileService::class)->getVillageProfileProps();
        $this->assertSame([], $publicProps['officials']);

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('officials', 0));
    }

    public function test_active_confirmed_potential_with_required_metadata_and_optional_source_url_can_be_verified(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $potential = VillagePotential::factory()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Sentra Olahan Bandeng Desa Pepe',
            'tag' => 'Ekonomi Lokal',
            'description' => 'Kelompok pengolah bandeng asap warga RW 02 yang terkonfirmasi aktif.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Konfirmasi Pemerintah Desa Pepe',
            'source_url' => null,
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.potentials.verify', $potential))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fresh = $potential->fresh();
        $this->assertNotNull($fresh);
        $this->assertTrue($fresh->is_verified);
        $this->assertSame($admin->id, $fresh->verified_by);
        $this->assertNotNull($fresh->verified_at);
        $this->assertTrue($fresh->isCurrentConfirmed());
        $this->assertFalse($fresh->isVerifiedHistoricalArchive());
    }

    /**
     * @param  array<string, mixed>  $overrideAttributes
     */
    #[TestWith(['data_year', ['data_year' => null]])]
    #[TestWith(['source_type', ['source_type' => null]])]
    #[TestWith(['source_name', ['source_name' => null]])]
    #[TestWith(['source_name', ['source_name' => '   ']])]
    public function test_active_confirmed_potential_without_required_metadata_cannot_be_verified(
        string $expectedErrorField,
        array $overrideAttributes,
    ): void {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $potential = VillagePotential::factory()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Aktif Uji',
            'description' => 'Deskripsi lengkap potensi aktif uji.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::OfficialVillageProfile,
            'source_name' => 'Profil Resmi Desa Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'is_active' => true,
            ...$overrideAttributes,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.potentials.verify', $potential))
            ->assertRedirect()
            ->assertSessionHasErrors($expectedErrorField);

        $fresh = $potential->fresh();
        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_verified);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
    }

    public function test_historical_potential_with_year_and_source_can_be_verified_without_becoming_active_confirmed(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $historical = VillagePotential::factory()
            ->historical(dataYear: 2021, publicationYear: 2021)
            ->create([
                'village_profile_id' => $profile->id,
                'title' => 'Program Budidaya Lele RT 17 (Arsip 2021)',
                'description' => 'Dokumentasi program pemberdayaan masyarakat tahun 2021.',
                'is_active' => true,
            ]);

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.potentials.verify', $historical))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $fresh = $historical->fresh();
        $this->assertNotNull($fresh);
        $this->assertTrue($fresh->is_verified);
        $this->assertSame(PotentialActivityStatus::Historical, $fresh->activity_status);
        $this->assertTrue($fresh->isHistorical());
        $this->assertTrue($fresh->isVerifiedHistoricalArchive());
        $this->assertFalse($fresh->isCurrentConfirmed());
    }

    /**
     * @param  array<string, mixed>  $overrideAttributes
     */
    #[TestWith(['data_year', ['data_year' => null]])]
    #[TestWith(['source_type', ['source_type' => null]])]
    #[TestWith(['source_name', ['source_name' => null]])]
    #[TestWith(['source_name', ['source_name' => '   ']])]
    public function test_historical_potential_without_year_or_source_cannot_be_verified(
        string $expectedErrorField,
        array $overrideAttributes,
    ): void {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $historical = VillagePotential::factory()
            ->historical()
            ->create([
                'village_profile_id' => $profile->id,
                'is_active' => true,
                ...$overrideAttributes,
            ]);

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.potentials.verify', $historical))
            ->assertRedirect()
            ->assertSessionHasErrors($expectedErrorField);

        $fresh = $historical->fresh();
        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_verified);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
    }

    #[TestWith([PotentialActivityStatus::PendingConfirmation])]
    #[TestWith([PotentialActivityStatus::Inactive])]
    #[TestWith([PotentialActivityStatus::NotApplicable])]
    public function test_potential_with_disallowed_activity_status_cannot_be_verified(
        PotentialActivityStatus $disallowedStatus,
    ): void {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $potential = VillagePotential::factory()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Status Dilarang',
            'description' => 'Deskripsi lengkap potensi.',
            'data_year' => 2025,
            'source_type' => PotentialSourceType::OfficialStatistics,
            'source_name' => 'BPS Sidoarjo',
            'activity_status' => $disallowedStatus,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.potentials.verify', $potential))
            ->assertRedirect()
            ->assertSessionHasErrors('activity_status');

        $fresh = $potential->fresh();
        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_verified);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
    }

    public function test_inactive_potential_cannot_be_verified(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $potential = VillagePotential::factory()->inactive()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Nonaktif',
            'description' => 'Deskripsi lengkap potensi nonaktif.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.potentials.verify', $potential))
            ->assertRedirect()
            ->assertSessionHasErrors('is_active');

        $fresh = $potential->fresh();
        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_verified);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
    }

    public function test_restored_potential_becomes_inactive_unverified_and_excluded_from_public_payload(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $potential = VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Terpulihkan',
            'description' => 'Deskripsi lengkap potensi terpulihkan.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.portal-settings.potentials.destroy', $potential))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.portal-settings.potentials.restore', $potential))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $restored = $potential->fresh();
        $this->assertNotNull($restored);
        $this->assertNull($restored->deleted_at);
        $this->assertFalse($restored->is_active);
        $this->assertFalse($restored->is_verified);
        $this->assertNull($restored->verified_by);
        $this->assertNull($restored->verified_at);
        $this->assertFalse($restored->isCurrentConfirmed());

        $publicProps = app(PublicVillageProfileService::class)->getVillageProfileProps();
        $this->assertSame([], $publicProps['potentials']);

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('potentials', 0));
    }

    public function test_internal_fields_are_excluded_from_model_serializers_and_public_payload(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $official = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Bambang Hermawan',
            'role_title' => 'Sekretaris Desa',
            'category' => VillageOfficial::CATEGORY_SECRETARIAT,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $potential = VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Pertanian Padi',
            'tag' => 'Pertanian',
            'description' => 'Potensi lahan pertanian produktif warga Desa Pepe.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::OfficialVillageProfile,
            'source_name' => 'Profil Resmi Desa Pepe',
            'confirmation_note' => 'CATATAN RAHASIA ADMIN YANG TIDAK BOLEH BOCOR',
            'link_url' => 'javascript:alert(1)',
            'source_url' => 'javascript:alert(2)',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $forbiddenInternalKeys = [
            'confirmation_note',
            'verified_by',
            'verified_at',
            'created_by',
            'updated_by',
            'deleted_at',
        ];

        foreach ([$official->toArray(), $official->toPublicArray()] as $serializedOfficial) {
            foreach ($forbiddenInternalKeys as $key) {
                $this->assertArrayNotHasKey($key, $serializedOfficial);
            }
        }

        $publicPotential = $potential->toPublicArray();

        foreach ([$potential->toArray(), $publicPotential] as $serializedPotential) {
            foreach ($forbiddenInternalKeys as $key) {
                $this->assertArrayNotHasKey($key, $serializedPotential);
            }
        }

        $this->assertNull($publicPotential['link_url']);
        $this->assertNull($publicPotential['source_url']);

        $publicProps = app(PublicVillageProfileService::class)->getVillageProfileProps();
        $this->assertCount(1, $publicProps['officials']);
        $this->assertCount(1, $publicProps['potentials']);

        foreach ($forbiddenInternalKeys as $key) {
            $this->assertArrayNotHasKey($key, $publicProps['officials'][0]);
            $this->assertArrayNotHasKey($key, $publicProps['potentials'][0]);
        }

        $this->assertNull($publicProps['potentials'][0]['link_url']);
    }

    public function test_official_and_potential_mutations_invalidate_both_public_and_pepebot_caches(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $official = VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Perangkat Cache Uji',
            'role_title' => 'Kasi Kesejahteraan',
            'category' => VillageOfficial::CATEGORY_STAFF,
        ]);
        $potential = VillagePotential::factory()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Cache Uji',
            'tag' => 'Ekonomi',
            'description' => 'Deskripsi potensi cache uji.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
        ]);

        $warmCaches = static function (): void {
            app(PublicVillageProfileService::class)->getVillageProfileProps();
            app(VillageKnowledgeRepository::class)->all();
        };

        $assertCachesCleared = function () use ($warmCaches): void {
            $this->assertFalse(Cache::has(PublicVillageProfileService::CACHE_KEY));
            $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
            $warmCaches();
            $this->assertTrue(Cache::has(PublicVillageProfileService::CACHE_KEY));
            $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        };

        $warmCaches();
        $this->assertTrue(Cache::has(PublicVillageProfileService::CACHE_KEY));
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $this->actingAs($admin)->patch(route('admin.portal-settings.officials.verify', $official))->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->patch(route('admin.portal-settings.officials.unverify', $official))->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->put(route('admin.portal-settings.officials.update', $official), [
            'name' => 'Perangkat Cache Diperbarui',
            'role_title' => 'Kasi Kesejahteraan',
            'category' => VillageOfficial::CATEGORY_STAFF,
            'is_active' => true,
        ])->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->patch(route('admin.portal-settings.officials.toggle-active', $official))->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->delete(route('admin.portal-settings.officials.destroy', $official))->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->post(route('admin.portal-settings.officials.restore', $official))->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->patch(route('admin.portal-settings.potentials.verify', $potential))->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->patch(route('admin.portal-settings.potentials.unverify', $potential))->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->put(route('admin.portal-settings.potentials.update', $potential), [
            'title' => 'Potensi Cache Diperbarui',
            'tag' => 'Ekonomi',
            'description' => 'Deskripsi potensi cache diperbarui.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation->value,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed->value,
            'is_active' => true,
        ])->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->patch(route('admin.portal-settings.potentials.toggle-active', $potential))->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->delete(route('admin.portal-settings.potentials.destroy', $potential))->assertRedirect();
        $assertCachesCleared();

        $this->actingAs($admin)->post(route('admin.portal-settings.potentials.restore', $potential))->assertRedirect();
        $assertCachesCleared();
    }

    public function test_editing_verified_official_or_potential_into_ineligible_state_clears_verification(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $official = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Pejabat Awal',
            'role_title' => 'Kasi Pelayanan',
            'category' => VillageOfficial::CATEGORY_STAFF,
            'is_active' => true,
        ]);

        $potential = VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Awal',
            'tag' => 'Ekonomi',
            'description' => 'Deskripsi awal terverifikasi.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->put(route('admin.portal-settings.officials.update', $official), [
            'name' => '',
            'role_title' => 'Kasi Pelayanan',
            'category' => VillageOfficial::CATEGORY_STAFF,
            'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $freshOfficial = $official->fresh();
        $this->assertNotNull($freshOfficial);
        $this->assertNull($freshOfficial->name);
        $this->assertFalse($freshOfficial->is_verified);
        $this->assertNull($freshOfficial->verified_by);
        $this->assertNull($freshOfficial->verified_at);

        $this->actingAs($admin)->put(route('admin.portal-settings.potentials.update', $potential), [
            'title' => 'Potensi Awal',
            'tag' => 'Ekonomi',
            'description' => 'Deskripsi awal terverifikasi.',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation->value,
            'source_name' => 'Pemdes Pepe',
            'activity_status' => PotentialActivityStatus::PendingConfirmation->value,
            'is_active' => true,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $freshPotential = $potential->fresh();
        $this->assertNotNull($freshPotential);
        $this->assertFalse($freshPotential->is_verified);
        $this->assertNull($freshPotential->verified_by);
        $this->assertNull($freshPotential->verified_at);
    }
}
