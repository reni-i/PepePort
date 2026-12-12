<?php

namespace Tests\Feature;

use App\Enums\UmkmVerificationStatus;
use App\Models\Umkm;
use App\Models\User;
use App\Models\VillageKnowledge;
use App\Services\PepeBot\VillageKnowledgeRepository;
use App\Services\Portal\PublicUmkmProvider;
use Database\Seeders\VillageKnowledgeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class VillageKnowledgeRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_entries_are_loaded_with_verified_entries_first(): void
    {
        VillageKnowledge::factory()->create([
            'slug' => 'draf-umkm',
            'title' => 'Draf UMKM Contoh',
            'category' => 'Katalog UMKM',
            'reference_url' => null,
            'keywords' => ['umkm', 'produk'],
            'summary' => 'Ringkasan draf UMKM.',
            'content' => null,
            'is_verified' => false,
            'is_active' => true,
        ]);

        VillageKnowledge::factory()->verified()->create([
            'slug' => 'layanan-resmi',
            'title' => 'Layanan Resmi Balai Desa',
            'category' => 'Layanan Desa',
            'reference_url' => '/layanan',
            'keywords' => ['layanan resmi', 'balai desa'],
            'summary' => 'Ringkasan layanan resmi.',
            'content' => 'Jam operasional Senin-Jumat 08.00-15.00 WIB.',
            'is_active' => true,
        ]);

        $repository = app(VillageKnowledgeRepository::class);
        $entries = $repository->all();

        $this->assertCount(2, $entries);

        $this->assertSame('layanan-resmi', $entries[0]['id']);
        $this->assertSame('Layanan Resmi Balai Desa', $entries[0]['title']);
        $this->assertSame('Layanan Desa', $entries[0]['category']);
        $this->assertSame('/layanan', $entries[0]['url']);
        $this->assertSame(['layanan resmi', 'balai desa'], $entries[0]['keywords']);
        $this->assertSame('Ringkasan layanan resmi.', $entries[0]['summary']);
        $this->assertSame('Jam operasional Senin-Jumat 08.00-15.00 WIB.', $entries[0]['content']);
        $this->assertTrue($entries[0]['is_verified']);

        $this->assertSame('draf-umkm', $entries[1]['id']);
        $this->assertSame('', $entries[1]['url']);
        $this->assertNull($entries[1]['content']);
        $this->assertFalse($entries[1]['is_verified']);
    }

    public function test_inactive_and_soft_deleted_entries_are_excluded(): void
    {
        VillageKnowledge::factory()->create([
            'slug' => 'entri-aktif',
            'is_active' => true,
        ]);

        VillageKnowledge::factory()->inactive()->create([
            'slug' => 'entri-nonaktif',
        ]);

        $softDeleted = VillageKnowledge::factory()->create([
            'slug' => 'entri-terhapus',
            'is_active' => true,
        ]);
        $softDeleted->delete();

        $entries = app(VillageKnowledgeRepository::class)->all();

        $this->assertCount(1, $entries);
        $this->assertSame('entri-aktif', $entries[0]['id']);
    }

    public function test_cache_hit_serves_entries_without_repeating_database_queries(): void
    {
        VillageKnowledge::factory()->create([
            'slug' => 'profil-desa-test',
            'is_active' => true,
        ]);

        $repository = app(VillageKnowledgeRepository::class);
        $repository->clearCache();

        DB::flushQueryLog();
        DB::enableQueryLog();

        $firstCall = $repository->all();
        $firstQueriesCount = count(DB::getQueryLog());

        DB::flushQueryLog();
        $secondCall = $repository->all();
        $secondQueriesCount = count(DB::getQueryLog());

        DB::disableQueryLog();

        $this->assertSame($firstCall, $secondCall);
        $this->assertGreaterThan(0, $firstQueriesCount);
        $this->assertSame(0, $secondQueriesCount);
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
    }

    public function test_create_update_delete_and_restore_invalidate_cache(): void
    {
        $repository = app(VillageKnowledgeRepository::class);

        $this->assertSame([], $repository->all());
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $knowledge = VillageKnowledge::factory()->create([
            'slug' => 'info-baru',
            'title' => 'Judul Awal',
            'is_active' => true,
        ]);

        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $firstRead = $repository->all();
        $this->assertCount(1, $firstRead);
        $this->assertSame('Judul Awal', $firstRead[0]['title']);
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $knowledge->update(['title' => 'Judul Diperbarui']);

        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $afterUpdate = $repository->all();
        $this->assertSame('Judul Diperbarui', $afterUpdate[0]['title']);
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $knowledge->delete();

        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertSame([], $repository->all());
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        $knowledge->restore();

        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $afterRestore = $repository->all();
        $this->assertCount(1, $afterRestore);
        $this->assertSame('Judul Diperbarui', $afterRestore[0]['title']);

        $knowledge->forceDelete();
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
    }

    public function test_empty_database_returns_empty_array_and_caches_empty_result(): void
    {
        VillageKnowledge::factory()->inactive()->create([
            'slug' => 'nonaktif-saja',
        ]);

        $repository = app(VillageKnowledgeRepository::class);
        $repository->clearCache();

        $entries = $repository->all();

        $this->assertSame([], $entries);
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertSame([], Cache::get(VillageKnowledgeRepository::CACHE_KEY));
    }

    public function test_database_error_returns_static_fallback_without_caching_it(): void
    {
        Log::spy();
        Cache::forget(VillageKnowledgeRepository::CACHE_KEY);

        Schema::dropIfExists('village_knowledges');

        $repository = app(VillageKnowledgeRepository::class);
        $entries = $repository->all();

        $this->assertCount(5, $entries);
        $this->assertSame('profil-desa', $entries[0]['id']);

        foreach ($entries as $entry) {
            $this->assertFalse($entry['is_verified']);
        }

        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message): bool => $message === 'Failed to load PepeBot knowledge from database; using emergency fallback entries.');
    }

    public function test_invalid_keywords_are_sanitized_safely(): void
    {
        DB::table('village_knowledges')->insert([
            'slug' => 'sanitasi-keywords',
            'title' => 'Entri Sanitasi Keyword',
            'category' => 'Layanan Desa',
            'reference_url' => '/layanan',
            'keywords' => json_encode([' layanan ', 123, null, '', '   ', ['nested'], 'surat', 'layanan']),
            'summary' => 'Ringkasan sanitasi keyword.',
            'content' => null,
            'is_verified' => false,
            'is_active' => true,
            'source_type' => 'manual',
            'source_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $entries = app(VillageKnowledgeRepository::class)->all();

        $this->assertCount(1, $entries);
        $this->assertSame(['layanan', 'surat'], $entries[0]['keywords']);
    }

    public function test_cache_failures_do_not_crash_repository_reads(): void
    {
        VillageKnowledge::factory()->create([
            'slug' => 'tahan-gagal-cache',
            'is_active' => true,
        ]);

        Log::spy();

        Cache::shouldReceive('get')
            ->once()
            ->with(VillageKnowledgeRepository::CACHE_KEY)
            ->andThrow(new RuntimeException('Cache read failed'));

        Cache::shouldReceive('put')
            ->once()
            ->andThrow(new RuntimeException('Cache write failed'));

        $entries = app(VillageKnowledgeRepository::class)->all();

        $this->assertCount(1, $entries);
        $this->assertSame('tahan-gagal-cache', $entries[0]['id']);

        Log::shouldHaveReceived('warning')->twice();
    }

    public function test_umkm_eligibility_individual_entries_and_privacy_in_repository(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed(VillageKnowledgeSeeder::class);

        VillageKnowledge::factory()->verified()->create([
            'slug' => 'panduan-warga-manual',
            'title' => 'Panduan Manual Admin Tetap Aman',
            'is_active' => true,
        ]);

        $publicWithContact = Umkm::factory()->verified($admin)->withPublicContact('081234567890')->create([
            'name' => 'Sambal Sedati Asli',
            'slug' => 'sambal-sedati-asli',
            'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
            'short_description' => 'Olahan sambal kemasan rumahan warga Desa Pepe.',
            'address' => 'Dusun Pepe Tengah RT 02',
            'source_contact' => '081999111000',
            'confirmation_note' => 'Catatan internal admin rahasia',
            'source_url' => 'https://internal.source.example/map',
            'village_area_verified' => true,
            'is_active' => true,
        ]);

        $publicHiddenContact = Umkm::factory()->verified($admin)->create([
            'name' => 'Jahit Rapih Pepe',
            'slug' => 'jahit-rapih-pepe',
            'category' => Umkm::CATEGORY_FASHION,
            'address' => 'Dusun Pepe Barat RT 01',
            'source_contact' => '081888222333',
            'public_contact' => '081777444555',
            'is_contact_public' => false,
            'confirmation_note' => 'Kontak tidak diizinkan tayang',
            'village_area_verified' => true,
            'is_active' => true,
        ]);

        // Data tidak layak tayang: tidak boleh masuk ke repository
        Umkm::factory()->create(['name' => 'Kandidat Maps', 'slug' => 'kandidat-maps']);
        Umkm::factory()->pendingConfirmation()->inVillageArea()->create([
            'name' => 'Pending Konfirmasi',
            'slug' => 'pending-konfirmasi',
            'is_active' => true,
        ]);
        Umkm::factory()->inactiveOrInvalid()->create(['name' => 'Usaha Invalid', 'slug' => 'usaha-invalid']);
        Umkm::factory()->verified($admin)->create([
            'name' => 'Verified Nonaktif',
            'slug' => 'verified-nonaktif',
            'is_active' => false,
        ]);
        Umkm::factory()->verified($admin)->inVillageArea(false)->create([
            'name' => 'Verified Luar Wilayah',
            'slug' => 'verified-luar-wilayah',
        ]);
        $trashed = Umkm::factory()->verified($admin)->create([
            'name' => 'Verified Terhapus',
            'slug' => 'verified-terhapus',
        ]);
        $trashed->delete();

        $repository = app(VillageKnowledgeRepository::class);
        $repository->clearCache();
        $entries = $repository->all();

        $ids = array_column($entries, 'id');

        // Entri manual admin tetap utuh
        $this->assertContains('panduan-warga-manual', $ids);

        // Hanya 2 UMKM layak tayang yang memiliki entri individual umkm:<slug>
        $this->assertContains('umkm:sambal-sedati-asli', $ids);
        $this->assertContains('umkm:jahit-rapih-pepe', $ids);
        $this->assertNotContains('umkm:kandidat-maps', $ids);
        $this->assertNotContains('umkm:pending-konfirmasi', $ids);
        $this->assertNotContains('umkm:usaha-invalid', $ids);
        $this->assertNotContains('umkm:verified-nonaktif', $ids);
        $this->assertNotContains('umkm:verified-luar-wilayah', $ids);
        $this->assertNotContains('umkm:verified-terhapus', $ids);

        // Cek entri indeks umkm-katalog
        $indexEntry = collect($entries)->firstWhere('id', 'umkm-katalog');
        $this->assertIsArray($indexEntry);
        $this->assertTrue($indexEntry['is_verified']);
        $this->assertSame('/umkm', $indexEntry['url']);
        $this->assertStringContainsString('Terdapat 2 UMKM terverifikasi resmi', $indexEntry['summary']);
        $this->assertStringContainsString('Makanan dan Minuman: 1', $indexEntry['summary']);
        $this->assertStringContainsString('Fashion: 1', $indexEntry['summary']);
        $this->assertStringContainsString('Sambal Sedati Asli', $indexEntry['summary']);
        $this->assertStringNotContainsString('data contoh', mb_strtolower($indexEntry['summary']));

        // Cek entri individual dengan kontak publik
        $entryWithContact = collect($entries)->firstWhere('id', 'umkm:sambal-sedati-asli');
        $this->assertIsArray($entryWithContact);
        $this->assertTrue($entryWithContact['is_verified']);
        $this->assertSame('/umkm/'.$publicWithContact->slug, $entryWithContact['url']);
        $this->assertSame('UMKM - '.Umkm::CATEGORY_FOOD_BEVERAGE, $entryWithContact['category']);
        $this->assertStringContainsString('Dusun Pepe Tengah RT 02', $entryWithContact['summary']);
        $this->assertStringContainsString('081234567890', $entryWithContact['summary']);
        $this->assertStringNotContainsString('081999111000', $entryWithContact['summary']);
        $this->assertStringNotContainsString('Catatan internal admin rahasia', (string) ($entryWithContact['content'] ?? ''));

        // Cek entri individual dengan is_contact_public = false (kontak pribadi & public_contact disembunyikan)
        $entryHiddenContact = collect($entries)->firstWhere('id', 'umkm:jahit-rapih-pepe');
        $this->assertIsArray($entryHiddenContact);
        $this->assertStringContainsString('tidak dipublikasikan secara publik', $entryHiddenContact['summary']);
        $this->assertStringNotContainsString('081888222333', $entryHiddenContact['summary']);
        $this->assertStringNotContainsString('081777444555', $entryHiddenContact['summary']);
        $this->assertStringNotContainsString('Kontak tidak diizinkan tayang', (string) ($entryHiddenContact['content'] ?? ''));
        $this->assertStringNotContainsString('081888222333', implode(' ', $entryHiddenContact['keywords']));
        $this->assertSame($publicHiddenContact->name, $entryHiddenContact['title']);
    }

    public function test_umkm_index_handles_empty_catalog_many_records_and_query_failures_distinctly(): void
    {
        $this->seed(VillageKnowledgeSeeder::class);
        $repository = app(VillageKnowledgeRepository::class);
        $repository->clearCache();

        // 1. Katalog kosong -> penjelasan jujur tanpa dummy
        $emptyEntries = $repository->all();
        $emptyIndex = collect($emptyEntries)->firstWhere('id', 'umkm-katalog');
        $this->assertIsArray($emptyIndex);
        $this->assertFalse($emptyIndex['is_verified']);
        $this->assertStringContainsString('belum ada data pelaku usaha umkm terverifikasi', mb_strtolower($emptyIndex['summary']));
        $this->assertStringNotContainsString('data contoh', mb_strtolower($emptyIndex['summary']));
        $this->assertStringNotContainsString('dummy', mb_strtolower($emptyIndex['summary']));

        // 2. Banyak UMKM (35) -> batas panjang content indeks tetap terjaga (<= 1400 char)
        $admin = User::factory()->admin()->create();
        for ($i = 1; $i <= 35; $i++) {
            Umkm::factory()->verified($admin)->create([
                'name' => sprintf('Usaha Terverifikasi Desa Pepe Nomor %02d', $i),
                'slug' => sprintf('usaha-terverifikasi-pepe-%02d', $i),
                'sort_order' => $i,
            ]);
        }

        $manyEntries = $repository->all();
        $manyIndex = collect($manyEntries)->firstWhere('id', 'umkm-katalog');
        $this->assertIsArray($manyIndex);
        $this->assertStringContainsString('Terdapat 35 UMKM terverifikasi', $manyIndex['summary']);
        $this->assertLessThanOrEqual(1400, mb_strlen((string) $manyIndex['content']));

        // 3. Kegagalan query umkms -> tidak diklaim "belum ada UMKM terverifikasi"
        Schema::dropIfExists('umkms');
        $repository->clearCache();

        $failedEntries = $repository->all();
        $failedIndex = collect($failedEntries)->firstWhere('id', 'umkm-katalog');
        $this->assertIsArray($failedIndex);
        $this->assertFalse($failedIndex['is_verified']);
        $this->assertStringContainsString('sedang tidak tersedia', mb_strtolower($failedIndex['summary']));
        $this->assertStringNotContainsString('belum ada data pelaku usaha umkm terverifikasi', mb_strtolower($failedIndex['summary']));
    }

    public function test_umkm_observer_invalidates_both_public_umkm_and_pepebot_caches_on_lifecycle_events(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed(VillageKnowledgeSeeder::class);

        $umkm = Umkm::factory()->verified($admin)->create([
            'name' => 'Bakso Cak Din',
            'slug' => 'bakso-cak-din',
            'address' => 'Dusun Pepe RT 03',
            'short_description' => 'Bakso sapi asli Desa Pepe.',
            'confirmation_note' => 'Terverifikasi resmi.',
            'village_area_verified' => true,
            'is_active' => true,
        ]);

        $repository = app(VillageKnowledgeRepository::class);
        $umkmProvider = app(PublicUmkmProvider::class);

        // Isi cache keduanya
        $initialVersion = Cache::get(PublicUmkmProvider::CACHE_VERSION_KEY);
        $this->assertContains('umkm:bakso-cak-din', array_column($repository->all(), 'id'));
        $this->assertSame(1, $umkmProvider->getCatalogProps()['umkms']['total']);
        $this->assertTrue(Cache::has(VillageKnowledgeRepository::CACHE_KEY));

        // 1. Nonaktifkan is_active -> cache PepeBot & PublicUmkmProvider terinvalidasi dan entri hilang
        $this->actingAs($admin)->patch(route('admin.umkm.toggle-active', $umkm))->assertSessionHasNoErrors();
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertNotSame($initialVersion, Cache::get(PublicUmkmProvider::CACHE_VERSION_KEY));
        $this->assertNotContains('umkm:bakso-cak-din', array_column($repository->all(), 'id'));
        $this->assertSame(0, $umkmProvider->getCatalogProps()['umkms']['total']);

        // Aktifkan lagi -> kembali masuk
        $this->actingAs($admin)->patch(route('admin.umkm.toggle-active', $umkm))->assertSessionHasNoErrors();
        $this->assertContains('umkm:bakso-cak-din', array_column($repository->all(), 'id'));

        // 2. Unverify -> cache dibersihkan dan langsung hilang
        $this->actingAs($admin)->patch(route('admin.umkm.unverify', $umkm), ['confirmation_note' => 'Review ulang'])->assertSessionHasNoErrors();
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertNotContains('umkm:bakso-cak-din', array_column($repository->all(), 'id'));

        // Verify ulang -> masuk kembali
        $this->actingAs($admin)->patch(route('admin.umkm.verify', $umkm), ['confirmation_note' => 'Terverifikasi kembali'])->assertSessionHasNoErrors();
        $this->assertContains('umkm:bakso-cak-din', array_column($repository->all(), 'id'));

        // 3. Soft delete & restore -> tetap tersembunyi setelah delete dan setelah restore (menunggu verifikasi ulang)
        $this->actingAs($admin)->delete(route('admin.umkm.destroy', $umkm))->assertRedirect();
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertNotContains('umkm:bakso-cak-din', array_column($repository->all(), 'id'));

        $this->actingAs($admin)->post(route('admin.umkm.restore', $umkm->id))->assertRedirect();
        $this->assertFalse(Cache::has(VillageKnowledgeRepository::CACHE_KEY));
        $this->assertNotContains('umkm:bakso-cak-din', array_column($repository->all(), 'id'));
        $this->assertSame(UmkmVerificationStatus::PendingConfirmation, $umkm->fresh()?->verification_status);
    }
}
