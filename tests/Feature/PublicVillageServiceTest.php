<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageProfile;
use App\Models\VillageService;
use App\Services\Portal\PublicVillageProfileService;
use App\Services\Portal\PublicVillageServiceProvider;
use Database\Seeders\VillageServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicVillageServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_shows_empty_state_props_when_no_published_services_exist(): void
    {
        VillageService::factory()->create([
            'slug' => 'layanan-belum-terverifikasi',
            'is_active' => true,
            'is_verified' => false,
        ]);

        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/layanan/index')
                ->where('categories', VillageService::CATEGORIES)
                ->has('services', 0),
            );
    }

    public function test_catalog_only_displays_active_and_verified_services_in_order(): void
    {
        $admin = User::factory()->admin()->create();

        $second = VillageService::factory()->verified($admin)->create([
            'title' => 'Surat Keterangan Usaha',
            'slug' => 'sku-warga',
            'category' => VillageService::CATEGORY_CERTIFICATE,
            'sort_order' => 2,
            'is_active' => true,
            'is_featured' => false,
        ]);

        $first = VillageService::factory()->verified($admin)->featured()->create([
            'title' => 'Pengantar KTP & KK',
            'slug' => 'pengantar-ktp-kk',
            'category' => VillageService::CATEGORY_POPULATION,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Tidak boleh muncul di katalog publik: belum terverifikasi, nonaktif, dan terhapus lunak.
        VillageService::factory()->create([
            'title' => 'Layanan Belum Verifikasi',
            'slug' => 'layanan-belum-verifikasi',
            'is_active' => true,
            'is_verified' => false,
        ]);

        VillageService::factory()->verified($admin)->inactive()->create([
            'title' => 'Layanan Nonaktif',
            'slug' => 'layanan-nonaktif',
        ]);

        $trashed = VillageService::factory()->verified($admin)->create([
            'title' => 'Layanan Terhapus',
            'slug' => 'layanan-terhapus',
            'is_active' => true,
        ]);
        $trashed->delete();

        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/layanan/index')
                ->where('categories', VillageService::CATEGORIES)
                ->has('services', 2)
                ->where('services.0.id', $first->id)
                ->where('services.0.code', '01')
                ->where('services.0.slug', 'pengantar-ktp-kk')
                ->where('services.0.is_featured', true)
                ->where('services.1.id', $second->id)
                ->where('services.1.code', '02')
                ->where('services.1.slug', 'sku-warga')
                ->where('services.1.is_featured', false),
            );
    }

    public function test_detail_renders_published_service_with_requirements_procedures_and_filtered_related_services(): void
    {
        $admin = User::factory()->admin()->create();

        $main = VillageService::factory()->verified($admin)->featured()->create([
            'title' => 'Surat Keterangan Domisili',
            'slug' => 'surat-keterangan-domisili',
            'category' => VillageService::CATEGORY_CERTIFICATE,
            'short_description' => 'Ringkasan domisili warga.',
            'description' => "Paragraf pertama domisili.\n\nParagraf kedua domisili.",
            'requirements' => ['KTP pemohon', 'Kartu Keluarga'],
            'procedures' => ['Siapkan dokumen', 'Ajukan di loket desa', 'Ambil surat'],
            'estimated_duration' => '1 hari kerja',
            'fee_information' => 'Gratis',
            'additional_info' => 'Bawa dokumen asli saat datang.',
            'sort_order' => 1,
        ]);

        $relatedSameCategory = VillageService::factory()->verified($admin)->create([
            'title' => 'Surat Keterangan Usaha',
            'slug' => 'sku-terkait',
            'category' => VillageService::CATEGORY_CERTIFICATE,
            'sort_order' => 2,
        ]);

        $relatedOtherCategory = VillageService::factory()->verified($admin)->create([
            'title' => 'Pengantar SKCK',
            'slug' => 'skck-terkait',
            'category' => VillageService::CATEGORY_GENERAL,
            'sort_order' => 3,
        ]);

        // Record yang tidak boleh masuk daftar terkait.
        VillageService::factory()->create([
            'slug' => 'terkait-belum-verifikasi',
            'category' => VillageService::CATEGORY_CERTIFICATE,
            'is_verified' => false,
        ]);

        VillageService::factory()->verified($admin)->inactive()->create([
            'slug' => 'terkait-nonaktif',
            'category' => VillageService::CATEGORY_CERTIFICATE,
        ]);

        $trashedRelated = VillageService::factory()->verified($admin)->create([
            'slug' => 'terkait-terhapus',
            'category' => VillageService::CATEGORY_CERTIFICATE,
        ]);
        $trashedRelated->delete();

        $this->get(route('layanan.show', $main->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/layanan/show')
                ->where('service.id', $main->id)
                ->where('service.slug', 'surat-keterangan-domisili')
                ->where('service.title', 'Surat Keterangan Domisili')
                ->where('service.category', VillageService::CATEGORY_CERTIFICATE)
                ->where('service.short_description', 'Ringkasan domisili warga.')
                ->where('service.paragraphs', ['Paragraf pertama domisili.', 'Paragraf kedua domisili.'])
                ->where('service.requirements', ['KTP pemohon', 'Kartu Keluarga'])
                ->where('service.procedures', ['Siapkan dokumen', 'Ajukan di loket desa', 'Ambil surat'])
                ->where('service.estimated_duration', '1 hari kerja')
                ->where('service.fee_information', 'Gratis')
                ->where('service.additional_info', 'Bawa dokumen asli saat datang.')
                ->has('relatedServices', 2)
                ->where('relatedServices.0.id', $relatedSameCategory->id)
                ->where('relatedServices.1.id', $relatedOtherCategory->id),
            );
    }

    public function test_detail_returns_not_found_for_unverified_inactive_trashed_or_unknown_slug(): void
    {
        $admin = User::factory()->admin()->create();

        VillageService::factory()->create([
            'slug' => 'detail-belum-verifikasi',
            'is_active' => true,
            'is_verified' => false,
        ]);

        VillageService::factory()->verified($admin)->inactive()->create([
            'slug' => 'detail-nonaktif',
        ]);

        $trashed = VillageService::factory()->verified($admin)->create([
            'slug' => 'detail-terhapus',
            'is_active' => true,
        ]);
        $trashed->delete();

        $this->get(route('layanan.show', 'detail-belum-verifikasi'))->assertNotFound();
        $this->get(route('layanan.show', 'detail-nonaktif'))->assertNotFound();
        $this->get(route('layanan.show', 'detail-terhapus'))->assertNotFound();
        $this->get(route('layanan.show', 'slug-tidak-pernah-ada'))->assertNotFound();
    }

    public function test_cache_is_populated_isolated_and_invalidated_on_all_admin_mutations(): void
    {
        $admin = User::factory()->admin()->create();
        VillageProfile::factory()->verified($admin)->create();

        // Hangatkan cache profil desa agar dapat dipastikan tetap terisolasi.
        $this->get(route('home'))->assertOk();
        $this->assertTrue(Cache::has(PublicVillageProfileService::CACHE_KEY));

        // 1. Admin tambah + verifikasi -> tampil & masuk cache.
        $this->actingAs($admin)
            ->post(route('admin.services.store'), [
                'title' => 'Layanan Cache Uji',
                'slug' => 'layanan-cache-uji',
                'category' => VillageService::CATEGORY_GENERAL,
                'short_description' => 'Ringkasan cache uji.',
                'description' => 'Deskripsi cache uji.',
                'requirements' => ['KTP'],
                'procedures' => ['Datang ke loket'],
                'is_featured' => false,
                'sort_order' => 10,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.services.index'));

        $service = VillageService::query()->where('slug', 'layanan-cache-uji')->firstOrFail();

        // Sebelum diverifikasi belum tampil.
        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('services', 0));

        $this->assertTrue(Cache::has(PublicVillageServiceProvider::CACHE_KEY));
        $this->assertTrue(Cache::has(PublicVillageProfileService::CACHE_KEY));

        // 2. Verifikasi -> invalidasi cache layanan saja & langsung tampil.
        $this->actingAs($admin)->patch(route('admin.services.verify', $service))->assertRedirect();
        $this->assertFalse(Cache::has(PublicVillageServiceProvider::CACHE_KEY));
        $this->assertTrue(Cache::has(PublicVillageProfileService::CACHE_KEY));

        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('services', 1)
                ->where('services.0.slug', 'layanan-cache-uji'),
            );

        // Saat cache hangat, request berikutnya tidak mengeksekusi query village_services.
        DB::enableQueryLog();
        $this->get(route('layanan.show', 'layanan-cache-uji'))->assertOk();
        $serviceQueries = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(fn (string $sql): bool => str_contains($sql, 'village_services'));
        DB::disableQueryLog();
        $this->assertCount(0, $serviceQueries);

        // 3. Edit kategori, sort_order, dan status unggulan -> invalidasi cache & tampil perubahan.
        $this->actingAs($admin)
            ->put(route('admin.services.update', $service), [
                'title' => 'Layanan Cache Diperbarui',
                'slug' => 'layanan-cache-uji',
                'category' => VillageService::CATEGORY_SOCIAL,
                'short_description' => 'Ringkasan diperbarui.',
                'description' => 'Deskripsi diperbarui.',
                'requirements' => ['KTP', 'KK'],
                'procedures' => ['Langkah A'],
                'is_featured' => true,
                'sort_order' => 1,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.services.index'));

        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('services.0.title', 'Layanan Cache Diperbarui')
                ->where('services.0.category', VillageService::CATEGORY_SOCIAL)
                ->where('services.0.is_featured', true)
                ->where('services.0.sort_order', 1),
            );

        // 4. Pembatalan verifikasi -> hilang dari publik & 404 di detail.
        $this->actingAs($admin)->patch(route('admin.services.unverify', $service))->assertRedirect();
        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('services', 0));
        $this->get(route('layanan.show', 'layanan-cache-uji'))->assertNotFound();

        // Verifikasi ulang, lalu uji soft delete & restore.
        $this->actingAs($admin)->patch(route('admin.services.verify', $service))->assertRedirect();
        $this->get(route('layanan.show', 'layanan-cache-uji'))->assertOk();

        // 5. Soft delete -> 404 & hilang dari katalog.
        $this->actingAs($admin)->delete(route('admin.services.destroy', $service))->assertRedirect();
        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('services', 0));
        $this->get(route('layanan.show', 'layanan-cache-uji'))->assertNotFound();

        // 6. Restore -> kembali tampil di katalog & detail.
        $this->actingAs($admin)->post(route('admin.services.restore', $service))->assertRedirect();
        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('services', 1));
        $this->get(route('layanan.show', 'layanan-cache-uji'))->assertOk();
    }

    public function test_public_service_props_do_not_leak_internal_audit_fields(): void
    {
        $admin = User::factory()->admin()->create();
        $service = VillageService::factory()->verified($admin)->create([
            'slug' => 'layanan-aman-publik',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        VillageService::factory()->verified($admin)->create([
            'slug' => 'layanan-aman-terkait',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $forbiddenKeys = [
            'is_verified',
            'is_active',
            'verified_by',
            'verified_at',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
            'deleted_at',
        ];

        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($forbiddenKeys): void {
                $props = $page->toArray()['props'];
                $item = $props['services'][0] ?? [];

                foreach ($forbiddenKeys as $key) {
                    $this->assertArrayNotHasKey($key, $item);
                }

                $this->assertArrayNotHasKey('description', $item);
            });

        $this->get(route('layanan.show', $service->slug))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($forbiddenKeys): void {
                $props = $page->toArray()['props'];
                $detail = $props['service'] ?? [];
                $related = $props['relatedServices'][0] ?? [];

                foreach ($forbiddenKeys as $key) {
                    $this->assertArrayNotHasKey($key, $detail);
                    $this->assertArrayNotHasKey($key, $related);
                }
            });
    }

    public function test_public_catalog_and_detail_separate_kantor_desa_and_plavon_channels_with_sub_services(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed(VillageServiceSeeder::class);

        // Saat belum diverifikasi, publik tidak boleh menampilkan layanan draft dan feature flag pengajuan tetap false.
        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('portal.submissions_enabled', false)
                ->has('services', 0),
            );

        // Verifikasi seluruh 16 layanan dalam database uji terisolasi.
        VillageService::query()
            ->whereNotIn('slug', VillageServiceSeeder::LEGACY_DUMMY_SLUGS)
            ->update([
                'is_verified' => true,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

        app(PublicVillageServiceProvider::class)->clearCache();

        $this->get(route('layanan.index'))
            ->assertOk()
            ->assertInertia(function (Assert $page): void {
                $page->where('portal.submissions_enabled', false)
                    ->where('plavonUrl', VillageService::PLAVON_URL)
                    ->has('services', 16);

                $services = collect($page->toArray()['props']['services']);
                $this->assertSame(9, $services->where('service_channel', VillageService::CHANNEL_KANTOR_DESA)->count());
                $this->assertSame(7, $services->where('service_channel', VillageService::CHANNEL_PLAVON)->count());
            });

        // Cek detail layanan Adminduk dengan sub-layanan dan ketentuan F1.01.
        $this->get(route('layanan.show', 'akta-kelahiran'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('portal.submissions_enabled', false)
                ->where('service.service_channel', VillageService::CHANNEL_PLAVON)
                ->where('service.external_url', VillageService::PLAVON_URL)
                ->where('service.estimated_duration', null)
                ->where('service.fee_information', null)
                ->has('service.sub_services', 2)
                ->where('service.sub_services.1.slug', 'anak-belum-masuk-kk')
                ->where('service.sub_services.1.action_note', 'Warga harus datang ke Balai Desa untuk mengisi formulir F1.01 terlebih dahulu sebelum mengajukan melalui PLAVON.'),
            );

        // Cek detail layanan Desa dengan persyaratan opsional.
        $this->get(route('layanan.show', 'surat-keterangan-belum-menikah'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('service.service_channel', VillageService::CHANNEL_KANTOR_DESA)
                ->where('service.external_url', null)
                ->where('service.estimated_duration', null)
                ->where('service.fee_information', null)
                ->where('service.requirement_items.2.requirement_type', VillageService::REQUIREMENT_TYPE_OPTIONAL),
            );
    }
}
