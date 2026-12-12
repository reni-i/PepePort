<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageService;
use Carbon\CarbonInterface;
use Database\Seeders\VillageServiceSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VillageServiceModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_creates_expected_columns_indexes_and_slug_uniqueness(): void
    {
        $this->assertTrue(Schema::hasTable('village_services'));

        $this->assertTrue(Schema::hasColumns('village_services', [
            'id',
            'title',
            'slug',
            'category',
            'service_channel',
            'short_description',
            'description',
            'requirements',
            'requirement_items',
            'procedures',
            'estimated_duration',
            'fee_information',
            'additional_info',
            'special_notes',
            'external_url',
            'is_featured',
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

        $this->assertFalse(Schema::hasColumn('village_services', 'icon'));
        $this->assertFalse(Schema::hasColumn('village_services', 'image_path'));

        $this->assertTrue(Schema::hasIndex('village_services', 'village_services_active_verified_sort_idx'));
        $this->assertTrue(Schema::hasIndex('village_services', 'village_services_cat_active_verified_sort_idx'));
        $this->assertTrue(Schema::hasIndex('village_services', 'village_services_channel_active_verified_sort_idx'));

        $this->assertTrue(Schema::hasTable('village_service_sub_services'));
        $this->assertTrue(Schema::hasColumns('village_service_sub_services', [
            'id',
            'village_service_id',
            'title',
            'slug',
            'summary',
            'action_note',
            'requirements',
            'procedures',
            'special_notes',
            'sort_order',
            'is_active',
        ]));

        // Field opsional dapat bernilai null.
        $nullableService = VillageService::factory()->create([
            'slug' => 'layanan-nullable-uji',
            'estimated_duration' => null,
            'fee_information' => null,
            'additional_info' => null,
        ]);

        $this->assertNull($nullableService->fresh()?->estimated_duration);
        $this->assertNull($nullableService->fresh()?->fee_information);
        $this->assertNull($nullableService->fresh()?->additional_info);

        // Duplikasi slug ditolak pada level database.
        $this->expectException(QueryException::class);

        VillageService::factory()->create([
            'slug' => 'layanan-nullable-uji',
        ]);
    }

    public function test_model_supports_casts_user_relations_soft_deletes_and_null_on_delete(): void
    {
        $creator = User::factory()->admin()->create();
        $updater = User::factory()->admin()->create();
        $verifier = User::factory()->admin()->create();

        $service = VillageService::factory()
            ->verified($verifier)
            ->featured()
            ->create([
                'title' => 'Layanan Surat Pengantar Uji',
                'slug' => 'layanan-surat-pengantar-uji',
                'category' => VillageService::CATEGORY_CERTIFICATE,
                'requirements' => ['Dokumen A', 'Dokumen B'],
                'procedures' => ['Langkah 1', 'Langkah 2'],
                'is_active' => true,
                'created_by' => $creator->id,
                'updated_by' => $updater->id,
            ]);

        $fresh = $service->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(['Dokumen A', 'Dokumen B'], $fresh->requirements);
        $this->assertSame(['Langkah 1', 'Langkah 2'], $fresh->procedures);
        $this->assertTrue($fresh->is_featured);
        $this->assertTrue($fresh->is_active);
        $this->assertTrue($fresh->is_verified);
        $this->assertInstanceOf(CarbonInterface::class, $fresh->verified_at);
        $this->assertSame($creator->id, $fresh->creator?->id);
        $this->assertSame($updater->id, $fresh->updater?->id);
        $this->assertSame($verifier->id, $fresh->verifier?->id);

        // Soft delete bekerja.
        $fresh->delete();
        $this->assertSoftDeleted('village_services', ['id' => $fresh->id]);

        // Slug milik record yang terhapus lunak tidak boleh dipakai ulang.
        try {
            VillageService::factory()->create([
                'slug' => 'layanan-surat-pengantar-uji',
            ]);
            $this->fail('Expected QueryException when reusing trashed service slug.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }

        // Foreign key audit menggunakan nullOnDelete ketika user dihapus.
        $verifier->delete();
        $creator->delete();
        $updater->delete();

        $afterUserDelete = VillageService::withTrashed()->findOrFail($fresh->id);
        $this->assertNull($afterUserDelete->verified_by);
        $this->assertNull($afterUserDelete->created_by);
        $this->assertNull($afterUserDelete->updated_by);
    }

    public function test_model_blocks_mass_assignment_on_audit_and_verification_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $created = VillageService::create([
            'title' => 'Layanan Mass Assignment Uji',
            'slug' => 'layanan-mass-assignment-uji',
            'category' => VillageService::CATEGORY_GENERAL,
            'short_description' => 'Ringkasan layanan uji.',
            'description' => 'Deskripsi layanan uji.',
            'requirements' => ['Syarat 1'],
            'procedures' => ['Prosedur 1'],
            'is_verified' => true,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $fresh = $created->fresh();
        $this->assertNotNull($fresh);
        $this->assertFalse($fresh->is_verified);
        $this->assertNull($fresh->verified_by);
        $this->assertNull($fresh->verified_at);
        $this->assertNull($fresh->created_by);
        $this->assertNull($fresh->updated_by);

        $fresh->update([
            'title' => 'Layanan Diperbarui Uji',
            'is_verified' => true,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $updated = $fresh->fresh();
        $this->assertNotNull($updated);
        $this->assertSame('Layanan Diperbarui Uji', $updated->title);
        $this->assertFalse($updated->is_verified);
        $this->assertNull($updated->verified_by);
        $this->assertNull($updated->verified_at);
        $this->assertNull($updated->created_by);
        $this->assertNull($updated->updated_by);
    }

    public function test_policy_grants_admin_and_denies_warga_and_force_delete(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $service = VillageService::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('viewAny', VillageService::class));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $service));
        $this->assertTrue(Gate::forUser($admin)->allows('create', VillageService::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $service));
        $this->assertTrue(Gate::forUser($admin)->allows('verify', $service));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $service));
        $this->assertTrue(Gate::forUser($admin)->allows('restore', $service));
        $this->assertFalse(Gate::forUser($admin)->allows('forceDelete', $service));

        $this->assertFalse(Gate::forUser($warga)->allows('viewAny', VillageService::class));
        $this->assertFalse(Gate::forUser($warga)->allows('view', $service));
        $this->assertFalse(Gate::forUser($warga)->allows('create', VillageService::class));
        $this->assertFalse(Gate::forUser($warga)->allows('update', $service));
        $this->assertFalse(Gate::forUser($warga)->allows('verify', $service));
        $this->assertFalse(Gate::forUser($warga)->allows('delete', $service));
        $this->assertFalse(Gate::forUser($warga)->allows('restore', $service));
        $this->assertFalse(Gate::forUser($warga)->allows('forceDelete', $service));
    }

    public function test_seeder_populates_sixteen_official_unverified_services_and_deactivates_unverified_legacy_dummies(): void
    {
        $legacyUnverified = VillageService::factory()->create([
            'slug' => VillageServiceSeeder::LEGACY_DUMMY_SLUGS[0],
            'title' => 'Legacy Dummy Unverified',
            'is_active' => true,
            'is_verified' => false,
        ]);

        $admin = User::factory()->admin()->create();
        $legacyVerified = VillageService::factory()->verified($admin)->create([
            'slug' => VillageServiceSeeder::LEGACY_DUMMY_SLUGS[1],
            'title' => 'Legacy Verified Custom Admin',
            'is_active' => true,
        ]);

        $this->seed(VillageServiceSeeder::class);

        // Layanan contoh lama tidak dihapus: yang belum terverifikasi dinonaktifkan, yang sudah terverifikasi dipertahankan.
        $this->assertFalse($legacyUnverified->fresh()?->is_active ?? true);
        $this->assertTrue($legacyVerified->fresh()?->is_active ?? false);
        $this->assertTrue($legacyVerified->fresh()?->is_verified ?? false);

        $officialServices = VillageService::query()
            ->whereNotIn('slug', VillageServiceSeeder::LEGACY_DUMMY_SLUGS)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(16, $officialServices);
        $this->assertSame(9, $officialServices->where('service_channel', VillageService::CHANNEL_KANTOR_DESA)->count());
        $this->assertSame(7, $officialServices->where('service_channel', VillageService::CHANNEL_PLAVON)->count());
        $this->assertSame(16, $officialServices->where('is_verified', false)->count());

        foreach ($officialServices as $service) {
            $this->assertContains($service->category, VillageService::CATEGORIES);
            $this->assertNotEmpty($service->requirements);
            $this->assertNotEmpty($service->procedures);
            $this->assertNull($service->estimated_duration);
            $this->assertNull($service->fee_information);

            if ($service->service_channel === VillageService::CHANNEL_PLAVON) {
                $this->assertSame(VillageService::PLAVON_URL, $service->external_url);
            } else {
                $this->assertNull($service->external_url);
            }
        }

        // Verifikasi relasi sub-layanan dan ketentuan wajib khusus.
        $kk = VillageService::query()->with('subServices')->where('slug', 'kartu-keluarga-kk')->firstOrFail();
        $this->assertCount(4, $kk->subServices);

        $aktaKelahiran = VillageService::query()->with('subServices')->where('slug', 'akta-kelahiran')->firstOrFail();
        $this->assertCount(2, $aktaKelahiran->subServices);
        $belumMasukKk = $aktaKelahiran->subServices->firstWhere('slug', 'anak-belum-masuk-kk');
        $this->assertNotNull($belumMasukKk);
        $this->assertStringContainsString('F1.01', (string) $belumMasukKk->action_note);

        $ktp = VillageService::query()->with('subServices')->where('slug', 'ktp')->firstOrFail();
        $this->assertCount(2, $ktp->subServices);

        $firstService = $officialServices->firstOrFail();
        $firstService->forceFill([
            'title' => 'Domisili Usaha Terverifikasi Admin',
            'is_verified' => true,
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'updated_by' => $admin->id,
        ])->save();

        // Menjalankan seeder ulang bersifat idempoten dan tidak menimpa perubahan admin.
        $this->seed(VillageServiceSeeder::class);

        $this->assertSame(18, VillageService::query()->count());

        $reloadedFirst = $firstService->fresh();
        $this->assertNotNull($reloadedFirst);
        $this->assertSame('Domisili Usaha Terverifikasi Admin', $reloadedFirst->title);
        $this->assertTrue($reloadedFirst->is_verified);

        // Record yang sudah di-soft-delete oleh admin juga tidak dibuat ulang.
        $secondService = $officialServices->get(1);
        $this->assertNotNull($secondService);
        $secondService->delete();

        $this->seed(VillageServiceSeeder::class);

        $this->assertSame(18, VillageService::withTrashed()->count());
        $this->assertSoftDeleted('village_services', ['id' => $secondService->id]);
    }

    public function test_sub_service_relationship_cascades_on_force_delete(): void
    {
        $service = VillageService::factory()->plavon()->create([
            'slug' => 'uji-relasi-sub-layanan',
        ]);

        $sub = $service->subServices()->create([
            'title' => 'Sub Layanan Uji',
            'slug' => 'sub-layanan-uji',
            'requirements' => [
                ['label' => 'Foto KTP', 'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'condition_note' => null],
            ],
            'sort_order' => 1,
        ]);

        $this->assertDatabaseHas('village_service_sub_services', ['id' => $sub->id]);

        $service->forceDelete();

        $this->assertDatabaseMissing('village_service_sub_services', ['id' => $sub->id]);
    }
}
