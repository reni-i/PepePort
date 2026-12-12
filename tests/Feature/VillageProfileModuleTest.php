<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Services\Media\PublicImageStorage;
use Carbon\CarbonInterface;
use Database\Seeders\VillageProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VillageProfileModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_create_expected_tables_and_columns(): void
    {
        $this->assertTrue(Schema::hasTable('village_profiles'));
        $this->assertTrue(Schema::hasTable('village_officials'));
        $this->assertTrue(Schema::hasTable('village_potentials'));

        $this->assertTrue(Schema::hasColumns('village_profiles', [
            'id',
            'portal_name',
            'portal_tagline',
            'logo_path',
            'hero_subtitle',
            'hero_title',
            'hero_description',
            'hero_image_path',
            'hero_image_caption',
            'village_name',
            'district_name',
            'regency_name',
            'province_name',
            'region_code',
            'postal_code',
            'area_size',
            'population_summary',
            'territory_divisions',
            'profile_hero_subtitle',
            'profile_hero_title',
            'profile_hero_description',
            'history_title',
            'history_paragraphs',
            'history_image_path',
            'vision_text',
            'missions',
            'public_facilities',
            'office_address',
            'service_hours',
            'official_phone',
            'official_email',
            'official_instagram',
            'map_latitude',
            'map_longitude',
            'is_verified',
            'verified_by',
            'verified_at',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
        ]));

        $this->assertFalse(Schema::hasColumn('village_profiles', 'deleted_at'));

        $this->assertTrue(Schema::hasColumns('village_officials', [
            'id',
            'village_profile_id',
            'name',
            'role_title',
            'category',
            'scope',
            'photo_path',
            'sort_order',
            'is_active',
            'is_verified',
            'verified_by',
            'verified_at',
            'created_by',
            'updated_by',
            'deleted_at',
        ]));

        $this->assertTrue(Schema::hasColumns('village_potentials', [
            'id',
            'village_profile_id',
            'title',
            'tag',
            'description',
            'image_path',
            'link_url',
            'link_label',
            'sort_order',
            'is_active',
            'is_verified',
            'verified_by',
            'verified_at',
            'created_by',
            'updated_by',
            'deleted_at',
        ]));
    }

    public function test_models_support_casts_sorted_active_relations_soft_deletes_and_null_on_delete(): void
    {
        $creator = User::factory()->admin()->create();
        $updater = User::factory()->admin()->create();
        $verifier = User::factory()->admin()->create();

        $profile = VillageProfile::factory()
            ->verified($verifier)
            ->create([
                'map_latitude' => '-7.4501234',
                'map_longitude' => '112.7123456',
                'created_by' => $creator->id,
                'updated_by' => $updater->id,
            ]);

        $secondOfficial = VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'role_title' => 'Sekretaris Desa',
            'category' => VillageOfficial::CATEGORY_SECRETARIAT,
            'sort_order' => 2,
            'is_active' => true,
            'created_by' => $creator->id,
            'updated_by' => $updater->id,
        ]);

        $firstOfficial = VillageOfficial::factory()->verified($verifier)->create([
            'village_profile_id' => $profile->id,
            'role_title' => 'Kepala Desa',
            'category' => VillageOfficial::CATEGORY_LEADERSHIP,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $inactiveOfficial = VillageOfficial::factory()->inactive()->create([
            'village_profile_id' => $profile->id,
            'role_title' => 'Slot Nonaktif',
            'sort_order' => 0,
        ]);

        $trashedOfficial = VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'role_title' => 'Slot Terhapus',
            'sort_order' => 0,
        ]);

        Storage::fake(PublicImageStorage::DISK);
        $mediaPath = app(PublicImageStorage::class)->store(
            UploadedFile::fake()->image('perangkat.jpg', 100, 100),
            'portal/profil',
        );
        $trashedOfficial->forceFill(['photo_path' => $mediaPath])->save();
        $trashedOfficial->delete();

        $secondPotential = VillagePotential::factory()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Kedua',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $firstPotential = VillagePotential::factory()->verified($verifier)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Pertama',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $inactivePotential = VillagePotential::factory()->inactive()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Nonaktif',
            'sort_order' => 0,
        ]);
        $trashedPotential = VillagePotential::factory()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Terhapus',
            'sort_order' => 0,
        ]);
        $trashedPotential->delete();

        $freshProfile = $profile->fresh();
        $this->assertNotNull($freshProfile);
        $this->assertIsArray($freshProfile->history_paragraphs);
        $this->assertIsArray($freshProfile->missions);
        $this->assertIsArray($freshProfile->public_facilities);
        $this->assertTrue($freshProfile->is_verified);
        $this->assertInstanceOf(CarbonInterface::class, $freshProfile->verified_at);
        $this->assertSame('-7.4501234', $freshProfile->map_latitude);
        $this->assertSame('112.7123456', $freshProfile->map_longitude);
        $this->assertSame($creator->id, $freshProfile->creator?->id);
        $this->assertSame($updater->id, $freshProfile->updater?->id);
        $this->assertSame($verifier->id, $freshProfile->verifier?->id);

        $activeOfficialIds = $freshProfile->activeOfficials->pluck('id')->all();
        $this->assertSame([$firstOfficial->id, $secondOfficial->id], $activeOfficialIds);
        $this->assertNotContains($inactiveOfficial->id, $activeOfficialIds);
        $this->assertNotContains($trashedOfficial->id, $activeOfficialIds);

        $activePotentialIds = $freshProfile->activePotentials->pluck('id')->all();
        $this->assertSame([$firstPotential->id, $secondPotential->id], $activePotentialIds);
        $this->assertNotContains($inactivePotential->id, $activePotentialIds);
        $this->assertNotContains($trashedPotential->id, $activePotentialIds);

        $this->assertSame($freshProfile->id, $firstOfficial->villageProfile?->id);
        $this->assertSame($freshProfile->id, $firstPotential->villageProfile?->id);

        // Soft delete tidak boleh menghapus file media
        $this->assertSoftDeleted('village_officials', ['id' => $trashedOfficial->id]);
        $this->assertSoftDeleted('village_potentials', ['id' => $trashedPotential->id]);
        Storage::disk(PublicImageStorage::DISK)->assertExists($mediaPath);

        // nullOnDelete pada audit foreign keys ketika user dihapus
        $verifier->delete();
        $creator->delete();
        $updater->delete();

        $afterUserDelete = $freshProfile->fresh();
        $this->assertNotNull($afterUserDelete);
        $this->assertNull($afterUserDelete->verified_by);
        $this->assertNull($afterUserDelete->created_by);
        $this->assertNull($afterUserDelete->updated_by);

        $officialAfterUserDelete = $secondOfficial->fresh();
        $this->assertNotNull($officialAfterUserDelete);
        $this->assertNull($officialAfterUserDelete->created_by);
        $this->assertNull($officialAfterUserDelete->updated_by);
    }

    public function test_models_block_mass_assignment_on_audit_verification_and_parent_foreign_keys(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->create();

        $massProfile = VillageProfile::create([
            'portal_name' => 'PepePort Uji',
            'hero_subtitle' => 'Subjudul Uji',
            'hero_title' => 'Judul Uji',
            'hero_description' => 'Deskripsi uji.',
            'is_verified' => true,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $freshProfile = $massProfile->fresh();
        $this->assertNotNull($freshProfile);
        $this->assertFalse($freshProfile->is_verified);
        $this->assertNull($freshProfile->verified_by);
        $this->assertNull($freshProfile->verified_at);
        $this->assertNull($freshProfile->created_by);
        $this->assertNull($freshProfile->updated_by);

        $official = new VillageOfficial([
            'village_profile_id' => $profile->id,
            'role_title' => 'Kasi Uji',
            'category' => VillageOfficial::CATEGORY_STAFF,
            'is_verified' => true,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->assertNull($official->getAttribute('village_profile_id'));
        $official->village_profile_id = $profile->id;
        $official->save();

        $freshOfficial = $official->fresh();
        $this->assertNotNull($freshOfficial);
        $this->assertFalse($freshOfficial->is_verified);
        $this->assertNull($freshOfficial->verified_by);
        $this->assertNull($freshOfficial->verified_at);
        $this->assertNull($freshOfficial->created_by);
        $this->assertNull($freshOfficial->updated_by);

        $potential = new VillagePotential([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Uji',
            'tag' => 'Ekonomi',
            'description' => 'Deskripsi potensi uji.',
            'is_verified' => true,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->assertNull($potential->getAttribute('village_profile_id'));
        $potential->village_profile_id = $profile->id;
        $potential->save();

        $freshPotential = $potential->fresh();
        $this->assertNotNull($freshPotential);
        $this->assertFalse($freshPotential->is_verified);
        $this->assertNull($freshPotential->verified_by);
        $this->assertNull($freshPotential->verified_at);
        $this->assertNull($freshPotential->created_by);
        $this->assertNull($freshPotential->updated_by);
    }

    public function test_policies_authorize_only_admin_and_protect_singleton_and_force_delete(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $unknownRoleUser = User::factory()->warga()->create();
        DB::table('users')->where('id', $unknownRoleUser->id)->update(['role' => 'tamu_tidak_valid']);
        $unknownRoleUser = $unknownRoleUser->fresh();
        $this->assertNotNull($unknownRoleUser);

        $profile = VillageProfile::factory()->create();
        $official = VillageOfficial::factory()->create(['village_profile_id' => $profile->id]);
        $potential = VillagePotential::factory()->create(['village_profile_id' => $profile->id]);

        foreach (['viewAny', 'view', 'create', 'update', 'verify'] as $ability) {
            $targetProfile = in_array($ability, ['viewAny', 'create'], true) ? VillageProfile::class : $profile;
            $targetOfficial = in_array($ability, ['viewAny', 'create'], true) ? VillageOfficial::class : $official;
            $targetPotential = in_array($ability, ['viewAny', 'create'], true) ? VillagePotential::class : $potential;

            $this->assertTrue(Gate::forUser($admin)->allows($ability, $targetProfile));
            $this->assertTrue(Gate::forUser($admin)->allows($ability, $targetOfficial));
            $this->assertTrue(Gate::forUser($admin)->allows($ability, $targetPotential));

            $this->assertFalse(Gate::forUser($warga)->allows($ability, $targetProfile));
            $this->assertFalse(Gate::forUser($warga)->allows($ability, $targetOfficial));
            $this->assertFalse(Gate::forUser($warga)->allows($ability, $targetPotential));

            $this->assertFalse(Gate::forUser($unknownRoleUser)->allows($ability, $targetProfile));
            $this->assertFalse(Gate::forUser($unknownRoleUser)->allows($ability, $targetOfficial));
            $this->assertFalse(Gate::forUser($unknownRoleUser)->allows($ability, $targetPotential));
        }

        // Singleton profile tidak boleh dihapus via policy
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $profile));
        $this->assertFalse(Gate::forUser($admin)->allows('restore', $profile));
        $this->assertFalse(Gate::forUser($admin)->allows('forceDelete', $profile));

        // Official & potential boleh soft-delete & restore oleh admin, tetapi tidak forceDelete
        foreach ([$official, $potential] as $childModel) {
            $this->assertTrue(Gate::forUser($admin)->allows('delete', $childModel));
            $this->assertTrue(Gate::forUser($admin)->allows('restore', $childModel));
            $this->assertFalse(Gate::forUser($admin)->allows('forceDelete', $childModel));

            $this->assertFalse(Gate::forUser($warga)->allows('delete', $childModel));
            $this->assertFalse(Gate::forUser($warga)->allows('restore', $childModel));
        }
    }

    public function test_village_profile_seeder_is_idempotent_and_preserves_admin_modifications(): void
    {
        // Simulasi baris draf lama yang belum disentuh admin -> seeder wajib menyelaraskannya ke fakta resmi
        VillageProfile::query()->create([
            'portal_name' => 'PepePort',
            'portal_tagline' => 'Smart Digital Village Portal',
            'hero_subtitle' => 'Desa Pepe — Portal Resmi Masyarakat',
            'hero_title' => 'Sistem Informasi & Pelayanan Digital Desa Pepe',
            'hero_description' => 'Draf awal',
            'village_name' => 'Desa Pepe',
            'profile_hero_subtitle' => 'PROFIL RESMI DESA',
            'profile_hero_title' => 'Profil & Identitas Desa Pepe',
            'profile_hero_description' => 'Draf awal',
            'history_title' => 'Jejak Langkah Draf',
            'history_paragraphs' => ['Paragraf contoh lama'],
            'vision_text' => 'Visi contoh lama',
            'missions' => [
                ['code' => '01', 'title' => 'Contoh', 'description' => 'Contoh misi'],
            ],
            'public_facilities' => [
                ['name' => 'Fasilitas Contoh', 'status' => 'Contoh'],
            ],
            'is_verified' => false,
            'updated_by' => null,
        ]);

        $this->seed(VillageProfileSeeder::class);
        $this->seed(VillageProfileSeeder::class);

        $this->assertDatabaseCount('village_profiles', 1);
        $this->assertDatabaseCount('village_officials', 7);
        $this->assertDatabaseCount('village_potentials', 3);

        $profile = VillageProfile::query()->first();
        $this->assertNotNull($profile);
        $this->assertSame('PepePort', $profile->portal_name);
        $this->assertSame('Desa Pepe', $profile->village_name);
        $this->assertSame('Sedati', $profile->district_name);
        $this->assertSame('Kabupaten Sidoarjo', $profile->regency_name);
        $this->assertSame('Jawa Timur', $profile->province_name);
        $this->assertSame('3515172002', $profile->region_code);
        $this->assertSame('61253', $profile->postal_code);
        $this->assertTrue($profile->is_verified);
        $this->assertSame('Jalan H. Soelaiman No. 1, Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo', $profile->office_address);
        $this->assertSame('085179704781', $profile->official_phone);
        $this->assertSame('pepe@sidoarjokab.go.id', $profile->official_email);
        $this->assertSame('https://www.instagram.com/pemdes_pepe', $profile->official_instagram);
        $this->assertSame('-7.4032283', $profile->map_latitude);
        $this->assertSame('112.7683818', $profile->map_longitude);
        $this->assertNull($profile->area_size);
        $this->assertNull($profile->population_summary);
        $this->assertNull($profile->territory_divisions);
        $this->assertNull($profile->service_hours);
        $this->assertNull($profile->history_title);
        $this->assertSame([], $profile->history_paragraphs ?? []);
        $this->assertNull($profile->vision_text);
        $this->assertSame([], $profile->missions ?? []);
        $this->assertSame([], $profile->public_facilities ?? []);

        $officials = VillageOfficial::query()->orderBy('sort_order')->get();
        $this->assertCount(7, $officials);
        $this->assertSame([
            'Kepala Desa',
            'Sekretaris Desa',
            'Kaur Tata Usaha & Umum',
            'Kaur Keuangan & Perencanaan',
            'Kasi Pemerintahan',
            'Kasi Kesejahteraan & Pelayanan',
            'Kepala Dusun / Kewilayahan',
        ], $officials->pluck('role_title')->all());

        foreach ($officials as $official) {
            $this->assertNull($official->name);
            $this->assertNull($official->photo_path);
            $this->assertFalse($official->is_verified);
            $this->assertTrue($official->is_active);
        }

        // Simulasi pembaruan oleh admin -> tidak boleh tertimpa saat seeder dijalankan ulang
        $admin = User::factory()->admin()->create();
        $profile->forceFill([
            'office_address' => 'Jl. Balai Desa Resmi (Uji)',
            'is_verified' => true,
            'verified_by' => $admin->id,
            'updated_by' => $admin->id,
            'verified_at' => now(),
        ])->save();

        $headOfficial = $officials->first();
        $this->assertNotNull($headOfficial);
        $headOfficial->forceFill([
            'name' => 'Pejabat Resmi Uji',
            'is_verified' => true,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ])->save();

        $firstPotential = VillagePotential::query()->orderBy('sort_order')->first();
        $this->assertNotNull($firstPotential);
        $firstPotential->forceFill([
            'description' => 'Deskripsi terbaru dari admin.',
            'is_verified' => true,
        ])->save();

        $this->seed(VillageProfileSeeder::class);

        $this->assertDatabaseCount('village_profiles', 1);
        $this->assertDatabaseCount('village_officials', 7);
        $this->assertDatabaseCount('village_potentials', 3);

        $reloadedProfile = $profile->fresh();
        $this->assertNotNull($reloadedProfile);
        $this->assertSame('Jl. Balai Desa Resmi (Uji)', $reloadedProfile->office_address);
        $this->assertTrue($reloadedProfile->is_verified);

        $reloadedHead = $headOfficial->fresh();
        $this->assertNotNull($reloadedHead);
        $this->assertSame('Pejabat Resmi Uji', $reloadedHead->name);
        $this->assertTrue($reloadedHead->is_verified);

        $reloadedPotential = $firstPotential->fresh();
        $this->assertNotNull($reloadedPotential);
        $this->assertSame('Deskripsi terbaru dari admin.', $reloadedPotential->description);
        $this->assertTrue($reloadedPotential->is_verified);
    }
}
