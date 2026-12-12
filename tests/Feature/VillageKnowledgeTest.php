<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageKnowledge;
use App\Services\PepeBot\VillageKnowledgeRepository;
use Carbon\CarbonInterface;
use Database\Seeders\VillageKnowledgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VillageKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_village_knowledge_model_casts_relations_soft_deletes_and_null_on_delete(): void
    {
        $creator = User::factory()->create();
        $updater = User::factory()->create();
        $verifier = User::factory()->create();

        $knowledge = VillageKnowledge::factory()
            ->verified($verifier)
            ->create([
                'slug' => 'jam-pelayanan-balai-desa',
                'title' => 'Jam Pelayanan Balai Desa',
                'category' => 'Profil Desa',
                'keywords' => ['jam pelayanan', 'balai desa'],
                'created_by' => $creator->id,
                'updated_by' => $updater->id,
            ]);

        $fresh = $knowledge->fresh();
        $this->assertNotNull($fresh);
        $this->assertIsArray($fresh->keywords);
        $this->assertSame(['jam pelayanan', 'balai desa'], $fresh->keywords);
        $this->assertTrue($fresh->is_verified);
        $this->assertTrue($fresh->is_active);
        $this->assertInstanceOf(CarbonInterface::class, $fresh->verified_at);
        $this->assertSame($creator->id, $fresh->creator?->id);
        $this->assertSame($updater->id, $fresh->updater?->id);
        $this->assertSame($verifier->id, $fresh->verifier?->id);

        $verifier->delete();
        $afterUserDelete = $fresh->fresh();
        $this->assertNotNull($afterUserDelete);
        $this->assertNull($afterUserDelete->verified_by);

        $afterUserDelete->delete();
        $this->assertSoftDeleted('village_knowledges', ['id' => $knowledge->id]);
    }

    public function test_village_knowledge_seeder_aligns_entries_and_deactivates_legacy_service_slugs_idempotently(): void
    {
        foreach (['layanan-domisili', 'layanan-ktp-kk', 'layanan-sku', 'transparansi-ppid'] as $legacySlug) {
            VillageKnowledge::factory()->create([
                'slug' => $legacySlug,
                'is_active' => true,
                'is_verified' => false,
            ]);
        }

        $this->seed(VillageKnowledgeSeeder::class);
        $this->seed(VillageKnowledgeSeeder::class);

        $activeEntries = (new VillageKnowledgeRepository)->all();
        $activeIds = array_column($activeEntries, 'id');

        foreach (['profil-desa', 'layanan-katalog', 'kegiatan-indeks', 'umkm-katalog', 'berita-indeks'] as $manualSlug) {
            $this->assertContains($manualSlug, $activeIds);
        }

        // Integrasi read-model dinamis tahap 8D-11C menyertakan indeks agregat di memori tanpa menduplikasi ke DB
        $this->assertContains('perangkat-desa', $activeIds);
        $this->assertContains('potensi-desa', $activeIds);

        foreach (['layanan-domisili', 'layanan-ktp-kk', 'layanan-sku', 'transparansi-ppid'] as $legacySlug) {
            $this->assertNotContains($legacySlug, $activeIds);
        }

        $this->assertDatabaseCount('village_knowledges', 9);

        foreach (['layanan-domisili', 'layanan-ktp-kk', 'layanan-sku', 'transparansi-ppid'] as $legacySlug) {
            $legacy = VillageKnowledge::query()->where('slug', $legacySlug)->first();
            $this->assertNotNull($legacy);
            $this->assertFalse($legacy->is_active);
            $this->assertFalse($legacy->is_verified);
        }

        $verified = VillageKnowledge::query()->where('slug', 'profil-desa')->first();
        $this->assertNotNull($verified);
        $this->assertTrue($verified->is_verified);
        $this->assertTrue($verified->is_active);
        $this->assertSame('manual', $verified->source_type);

        foreach (['layanan-katalog', 'kegiatan-indeks', 'umkm-katalog', 'berita-indeks'] as $unverifiedSlug) {
            $unverified = VillageKnowledge::query()->where('slug', $unverifiedSlug)->first();
            $this->assertNotNull($unverified);
            $this->assertFalse($unverified->is_verified);
            $this->assertTrue($unverified->is_active);
            $this->assertSame('manual', $unverified->source_type);
        }
    }
}
