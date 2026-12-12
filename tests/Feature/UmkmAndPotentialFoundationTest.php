<?php

namespace Tests\Feature;

use App\Enums\PotentialActivityStatus;
use App\Enums\PotentialSourceType;
use App\Enums\UmkmVerificationStatus;
use App\Models\Umkm;
use App\Models\User;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use Database\Seeders\VillageProfileSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use ValueError;

class UmkmAndPotentialFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_umkms_and_village_potentials_migrations_have_expected_columns_and_constraints(): void
    {
        $this->assertTrue(Schema::hasTable('umkms'));
        $this->assertTrue(Schema::hasColumns('umkms', [
            'id',
            'name',
            'slug',
            'category',
            'short_description',
            'description',
            'address',
            'google_maps_url',
            'source_contact',
            'public_contact',
            'is_contact_public',
            'discovery_source',
            'source_url',
            'verification_status',
            'village_area_verified',
            'confirmation_note',
            'source_checked_at',
            'is_active',
            'sort_order',
            'verified_by',
            'verified_at',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));

        // Pastikan tidak ada duplikasi kolom is_verified pada tabel umkms
        $this->assertFalse(Schema::hasColumn('umkms', 'is_verified'));

        $this->assertTrue(Schema::hasTable('village_potentials'));
        $this->assertTrue(Schema::hasColumns('village_potentials', [
            'id',
            'village_profile_id',
            'title',
            'tag',
            'description',
            'image_path',
            'link_url',
            'link_label',
            'data_year',
            'publication_year',
            'source_name',
            'source_type',
            'source_url',
            'activity_status',
            'confirmation_note',
            'sort_order',
            'is_active',
            'is_verified',
            'verified_by',
            'verified_at',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
            'deleted_at',
        ]));
    }

    public function test_umkm_slug_must_be_unique(): void
    {
        Umkm::factory()->create([
            'name' => 'Usaha Uji Satu',
            'slug' => 'usaha-uji-unik',
        ]);

        $this->expectException(QueryException::class);

        Umkm::factory()->create([
            'name' => 'Usaha Uji Dua',
            'slug' => 'usaha-uji-unik',
        ]);
    }

    public function test_umkm_model_enum_only_accepts_allowed_verification_statuses(): void
    {
        $this->assertSame(
            ['candidate', 'pending_confirmation', 'verified', 'inactive_or_invalid'],
            UmkmVerificationStatus::values(),
        );

        $umkm = Umkm::factory()->create();

        $this->expectException(ValueError::class);

        $umkm->setAttribute('verification_status', 'status_tidak_sah');
    }

    public function test_umkm_database_rejects_disallowed_verification_status(): void
    {
        $this->expectException(QueryException::class);

        DB::table('umkms')->insert([
            'name' => 'Uji Constraint DB',
            'slug' => 'uji-constraint-db',
            'category' => Umkm::CATEGORY_SERVICE,
            'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
            'verification_status' => 'status_tidak_sah',
            'is_contact_public' => false,
            'village_area_verified' => false,
            'is_active' => false,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_umkm_can_be_created_updated_and_mass_assignment_protects_verification_fields(): void
    {
        $spoofUser = User::factory()->warga()->create();

        $created = Umkm::create([
            'name' => 'Usaha Sintetis Awal',
            'slug' => 'usaha-sintetis-awal',
            'category' => Umkm::CATEGORY_CRAFT,
            'short_description' => null,
            'description' => null,
            'address' => null,
            'google_maps_url' => null,
            'source_contact' => '081299998888',
            'public_contact' => '081211112222',
            'is_contact_public' => true,
            'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
            'source_url' => null,
            'verification_status' => UmkmVerificationStatus::Verified->value,
            'village_area_verified' => true,
            'is_active' => true,
            'verified_by' => $spoofUser->id,
            'verified_at' => now(),
            'created_by' => $spoofUser->id,
            'updated_by' => $spoofUser->id,
            'sort_order' => 5,
        ]);

        $fresh = $created->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame('Usaha Sintetis Awal', $fresh->name);
        $this->assertSame(UmkmVerificationStatus::Candidate, $fresh->verification_status);
        $this->assertFalse($fresh->village_area_verified);
        $this->assertFalse($fresh->is_active);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
        $this->assertNull($fresh->created_by);
        $this->assertNull($fresh->updated_by);

        $fresh->update([
            'name' => 'Usaha Sintetis Diperbarui',
            'short_description' => 'Ringkasan usaha diperbarui admin.',
            'address' => 'Dusun Tani Nelayan, Desa Pepe',
            'google_maps_url' => 'https://maps.google.com/?q=-7.4032,112.7683',
            'confirmation_note' => 'Catatan konfirmasi internal uji.',
        ]);

        $updated = $fresh->fresh();
        $this->assertNotNull($updated);
        $this->assertSame('Usaha Sintetis Diperbarui', $updated->name);
        $this->assertSame('Ringkasan usaha diperbarui admin.', $updated->short_description);
        $this->assertSame('Dusun Tani Nelayan, Desa Pepe', $updated->address);
        $this->assertSame('Catatan konfirmasi internal uji.', $updated->confirmation_note);
    }

    public function test_umkm_soft_delete_and_restore_work(): void
    {
        $umkm = Umkm::factory()->create([
            'slug' => 'umkm-soft-delete-uji',
        ]);

        $umkm->delete();

        $this->assertSoftDeleted('umkms', ['id' => $umkm->id]);
        $this->assertNull(Umkm::query()->where('slug', 'umkm-soft-delete-uji')->first());
        $this->assertNotNull(Umkm::withTrashed()->where('slug', 'umkm-soft-delete-uji')->first());

        $umkm->restore();

        $this->assertNotSoftDeleted('umkms', ['id' => $umkm->id]);
        $this->assertNotNull(Umkm::query()->where('slug', 'umkm-soft-delete-uji')->first());
    }

    public function test_public_contact_is_disabled_by_default_and_source_contact_is_never_exposed_as_public(): void
    {
        $admin = User::factory()->admin()->create();

        $candidateWithSourceContact = Umkm::factory()->create([
            'source_contact' => '081200001111',
            'public_contact' => '081200002222',
            'is_contact_public' => false,
        ]);

        $this->assertFalse($candidateWithSourceContact->is_contact_public);
        $this->assertNull($candidateWithSourceContact->visiblePublicContact());

        $verifiedWithoutConsent = Umkm::factory()->verified($admin)->create([
            'source_contact' => '081200001111',
            'public_contact' => '081200002222',
            'is_contact_public' => false,
        ]);

        $this->assertNull($verifiedWithoutConsent->visiblePublicContact());

        $verifiedWithConsent = Umkm::factory()->verified($admin)->withPublicContact('081200003333')->create([
            'source_contact' => '081200009999',
        ]);

        $this->assertSame('081200003333', $verifiedWithConsent->visiblePublicContact());
    }

    public function test_candidate_and_unverified_umkms_are_not_treated_as_verified_or_publicly_visible(): void
    {
        $admin = User::factory()->admin()->create();

        $candidate = Umkm::factory()->create([
            'slug' => 'kandidat-1',
        ]);
        $pending = Umkm::factory()->pendingConfirmation()->inVillageArea()->create([
            'slug' => 'pending-1',
        ]);
        $invalid = Umkm::factory()->inactiveOrInvalid()->create([
            'slug' => 'invalid-1',
        ]);
        $verifiedOutsideVillage = Umkm::factory()->verified($admin)->inVillageArea(false)->create([
            'slug' => 'verified-luar-batas',
        ]);
        $verifiedInactive = Umkm::factory()->verified($admin)->create([
            'slug' => 'verified-nonaktif',
            'is_active' => false,
        ]);
        $publicEligible = Umkm::factory()->verified($admin)->create([
            'slug' => 'verified-layak-tayang',
        ]);

        $this->assertTrue($candidate->isCandidate());
        $this->assertFalse($candidate->isVerified());
        $this->assertFalse($candidate->is_active);
        $this->assertFalse($candidate->isPubliclyVisible());

        $this->assertFalse($pending->isVerified());
        $this->assertFalse($pending->isPubliclyVisible());
        $this->assertFalse($invalid->isVerified());
        $this->assertFalse($invalid->isPubliclyVisible());

        // Lokasi di luar batas Desa Pepe wajib memisahkan status verifikasi usaha dan kelayakan wilayah
        $this->assertTrue($verifiedOutsideVillage->isVerified());
        $this->assertFalse($verifiedOutsideVillage->village_area_verified);
        $this->assertFalse($verifiedOutsideVillage->isPubliclyVisible());

        $this->assertTrue($verifiedInactive->isVerified());
        $this->assertFalse($verifiedInactive->isPubliclyVisible());

        $this->assertTrue($publicEligible->isPubliclyVisible());

        $this->assertSame(['kandidat-1'], Umkm::query()->candidates()->pluck('slug')->all());
        $this->assertSame(['pending-1'], Umkm::query()->pendingConfirmation()->pluck('slug')->all());
        $this->assertEqualsCanonicalizing(
            ['verified-luar-batas', 'verified-nonaktif', 'verified-layak-tayang'],
            Umkm::query()->verified()->pluck('slug')->all(),
        );
        $this->assertSame(['verified-layak-tayang'], Umkm::query()->publiclyVisible()->pluck('slug')->all());

        // Uji perubahan status eksplisit
        $candidate->markAsPendingConfirmation($admin, 'Sedang dikonfirmasi ke perangkat desa.');
        $candidate->refresh();
        $this->assertSame(UmkmVerificationStatus::PendingConfirmation, $candidate->verification_status);

        $candidate->markAsVerified($admin, activate: false);
        $candidate->refresh();
        $this->assertSame(UmkmVerificationStatus::Verified, $candidate->verification_status);
        $this->assertSame($admin->id, $candidate->verified_by);
        $this->assertNotNull($candidate->verified_at);
        $this->assertFalse($candidate->is_active);
    }

    public function test_umkm_policy_restricts_management_and_verification_to_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $umkm = Umkm::factory()->create();

        foreach (['viewAny', 'view', 'create', 'update', 'verify', 'delete', 'restore'] as $ability) {
            $args = in_array($ability, ['viewAny', 'create'], true) ? Umkm::class : $umkm;

            $this->assertTrue(Gate::forUser($admin)->allows($ability, $args));
            $this->assertFalse(Gate::forUser($warga)->allows($ability, $args));
        }

        $this->assertFalse(Gate::forUser($admin)->allows('forceDelete', $umkm));
        $this->assertFalse(Gate::forUser($warga)->allows('forceDelete', $umkm));
    }

    public function test_village_potentials_metadata_persists_source_type_distinct_years_and_activity_status(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        $historicalPotential = VillagePotential::factory()
            ->for($profile, 'villageProfile')
            ->verified($admin)
            ->create([
                'title' => 'Budidaya Lele Pondok Sedati Asri (Referensi 2021)',
                'tag' => 'Perikanan Air Tawar',
                'description' => 'Program pelatihan masa pandemi di lingkungan RT 17 RW 08.',
                'data_year' => 2021,
                'publication_year' => 2021,
                'source_name' => 'Jurnal Abdi Bhayangkara Vol. 3 No. 2',
                'source_type' => PotentialSourceType::CommunityServicePublication,
                'source_url' => 'https://ejournal.ubhara.ac.id/contoh-2021',
                'activity_status' => PotentialActivityStatus::Historical,
                'confirmation_note' => 'Data historis masa pandemi; keaktifan saat ini menunggu konfirmasi RT/Pemdes.',
            ]);

        $academicDifferentYear = VillagePotential::factory()
            ->for($profile, 'villageProfile')
            ->create([
                'title' => 'Industri Rumah Tangga Jamu Sinom',
                'tag' => 'Industri Rumah Tangga',
                'description' => 'Kajian peran ekonomi rumah tangga pengolah jamu sinom.',
                'data_year' => 2024,
                'publication_year' => 2025,
                'source_name' => 'Skripsi FEBI UIN Sunan Ampel Surabaya',
                'source_type' => PotentialSourceType::AcademicResearch,
                'source_url' => 'https://digilib.uinsa.ac.id/contoh-2025',
                'activity_status' => PotentialActivityStatus::PendingConfirmation,
                'confirmation_note' => 'Tahun pengambilan data berbeda dari tahun deposit 2025.',
            ]);

        $freshHistorical = $historicalPotential->fresh();
        $this->assertNotNull($freshHistorical);
        $this->assertSame(2021, $freshHistorical->data_year);
        $this->assertSame(2021, $freshHistorical->publication_year);
        $this->assertSame(PotentialSourceType::CommunityServicePublication, $freshHistorical->source_type);
        $this->assertSame(PotentialActivityStatus::Historical, $freshHistorical->activity_status);
        $this->assertTrue($freshHistorical->isHistorical());
        $this->assertFalse($freshHistorical->isCurrentConfirmed());

        $freshAcademic = $academicDifferentYear->fresh();
        $this->assertNotNull($freshAcademic);
        $this->assertSame(2024, $freshAcademic->data_year);
        $this->assertSame(2025, $freshAcademic->publication_year);
        $this->assertSame(PotentialSourceType::AcademicResearch, $freshAcademic->source_type);
        $this->assertSame(PotentialActivityStatus::PendingConfirmation, $freshAcademic->activity_status);
        $this->assertFalse($freshAcademic->is_verified);
        $this->assertFalse($freshAcademic->isCurrentConfirmed());
    }

    public function test_legacy_village_potentials_remain_readable_with_safe_defaults_and_existing_behavior_is_unchanged(): void
    {
        $this->seed(VillageProfileSeeder::class);

        $potentials = VillagePotential::query()->orderBy('sort_order')->get();
        $this->assertCount(3, $potentials);

        foreach ($potentials as $potential) {
            $this->assertTrue($potential->is_active);
            $this->assertFalse($potential->is_verified);
            $this->assertSame(PotentialActivityStatus::PendingConfirmation, $potential->activity_status);
            $this->assertNull($potential->data_year);
            $this->assertNull($potential->publication_year);
            $this->assertNull($potential->source_type);
            $this->assertNull($potential->source_name);
            $this->assertNotEmpty($potential->title);
            $this->assertNotEmpty($potential->tag);
            $this->assertNotEmpty($potential->description);
        }

        // Pastikan halaman publik UMKM tidak terhubung ke DB & halaman Transparansi tetap tidak tersedia
        $this->get(route('umkm.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/umkm/index'));

        $this->get('/transparansi')->assertNotFound();

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil-desa')
                ->has('potentials', 0),
            );
    }
}
