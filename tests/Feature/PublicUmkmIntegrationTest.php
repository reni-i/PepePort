<?php

namespace Tests\Feature;

use App\Enums\UmkmVerificationStatus;
use App\Models\Umkm;
use App\Models\User;
use App\Services\Portal\PublicUmkmProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicUmkmIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PublicUmkmProvider::class)->clearCache();
    }

    public function test_public_catalog_returns_empty_state_safely_when_database_has_no_verified_umkm(): void
    {
        Umkm::factory()->create(['name' => 'Kandidat Belum Verifikasi']);

        $this->get(route('umkm.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/index')
                ->has('umkms.data', 0)
                ->where('umkms.total', 0)
                ->where('categoryCounts.all', 0)
                ->where('categories', Umkm::CATEGORIES)
            )
            ->assertDontSee('Kandidat Belum Verifikasi');
    }

    public function test_public_catalog_only_displays_verified_active_village_area_non_deleted_umkms(): void
    {
        $admin = User::factory()->admin()->create();

        $publicUmkm = Umkm::factory()->verified($admin)->create([
            'name' => 'Kue Tradisional Pepe Resmi',
            'slug' => 'kue-tradisional-pepe-resmi',
            'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
            'village_area_verified' => true,
            'is_active' => true,
        ]);

        Umkm::factory()->create([
            'name' => 'Kandidat Google Maps',
            'slug' => 'kandidat-google-maps',
            'verification_status' => UmkmVerificationStatus::Candidate,
        ]);

        Umkm::factory()->pendingConfirmation()->inVillageArea()->create([
            'name' => 'Usaha Menunggu Konfirmasi',
            'slug' => 'usaha-menunggu-konfirmasi',
            'is_active' => true,
        ]);

        Umkm::factory()->inactiveOrInvalid()->create([
            'name' => 'Usaha Tidak Valid',
            'slug' => 'usaha-tidak-valid',
        ]);

        Umkm::factory()->verified($admin)->create([
            'name' => 'Terverifikasi Namun Nonaktif',
            'slug' => 'terverifikasi-namun-nonaktif',
            'is_active' => false,
        ]);

        Umkm::factory()->verified($admin)->inVillageArea(false)->create([
            'name' => 'Terverifikasi Luar Wilayah Pepe',
            'slug' => 'terverifikasi-luar-wilayah-pepe',
            'is_active' => true,
        ]);

        $trashedVerified = Umkm::factory()->verified($admin)->create([
            'name' => 'Terverifikasi Diarsipkan',
            'slug' => 'terverifikasi-diarsipkan',
            'is_active' => true,
        ]);
        $trashedVerified->delete();

        $this->get(route('umkm.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/index')
                ->has('umkms.data', 1)
                ->where('umkms.total', 1)
                ->where('umkms.data.0.id', $publicUmkm->id)
                ->where('umkms.data.0.name', 'Kue Tradisional Pepe Resmi')
                ->where('categoryCounts.all', 1)
                ->where('categoryCounts.'.Umkm::CATEGORY_FOOD_BEVERAGE, 1)
            )
            ->assertDontSee('Kandidat Google Maps')
            ->assertDontSee('Usaha Menunggu Konfirmasi')
            ->assertDontSee('Usaha Tidak Valid')
            ->assertDontSee('Terverifikasi Namun Nonaktif')
            ->assertDontSee('Terverifikasi Luar Wilayah Pepe')
            ->assertDontSee('Terverifikasi Diarsipkan');
    }

    public function test_public_catalog_supports_server_side_search_category_filter_and_pagination(): void
    {
        $admin = User::factory()->admin()->create();

        for ($i = 1; $i <= 11; $i++) {
            Umkm::factory()->verified($admin)->create([
                'name' => sprintf('Olahan Ikan Pepe %02d', $i),
                'slug' => sprintf('olahan-ikan-pepe-%02d', $i),
                'category' => Umkm::CATEGORY_FISHERY,
                'address' => 'Dusun Tani Nelayan, Desa Pepe',
                'sort_order' => $i,
            ]);
        }

        $craftMatch = Umkm::factory()->verified($admin)->create([
            'name' => 'Anyaman Bambu Spesial',
            'slug' => 'anyaman-bambu-spesial',
            'category' => Umkm::CATEGORY_CRAFT,
            'short_description' => 'Kerajinan anyaman tradisional khas warga Desa Pepe.',
            'address' => 'Dusun Pepe Tengah RT 02',
            'sort_order' => 20,
        ]);

        // Kandidat dengan kata kunci sama tidak boleh ikut tertampil pada hasil pencarian
        Umkm::factory()->create([
            'name' => 'Anyaman Kandidat Rahasia',
            'slug' => 'anyaman-kandidat-rahasia',
            'category' => Umkm::CATEGORY_CRAFT,
        ]);

        // Halaman 1 berisi 9 item, total 12 item, halaman 2 berisi 3 item
        $this->get(route('umkm.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/index')
                ->has('umkms.data', 9)
                ->where('umkms.per_page', 9)
                ->where('umkms.total', 12)
                ->where('umkms.last_page', 2)
                ->where('categoryCounts.'.Umkm::CATEGORY_FISHERY, 11)
                ->where('categoryCounts.'.Umkm::CATEGORY_CRAFT, 1)
            );

        // Filter kategori + pagination mempertahankan parameter query
        $this->get(route('umkm.index', [
            'category' => Umkm::CATEGORY_FISHERY,
            'page' => 2,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/index')
                ->has('umkms.data', 2)
                ->where('umkms.current_page', 2)
                ->where('umkms.total', 11)
                ->where('filters.category', Umkm::CATEGORY_FISHERY)
            );

        // Halaman melebihi last_page diarahkan ke halaman terakhir dengan query terjaga
        $this->get(route('umkm.index', [
            'category' => Umkm::CATEGORY_FISHERY,
            'page' => 99,
        ]))->assertRedirect(route('umkm.index', [
            'category' => Umkm::CATEGORY_FISHERY,
            'page' => 2,
        ]));

        // Pencarian + filter kategori + wildcard LIKE escape aman
        $this->get(route('umkm.index', [
            'search' => 'Bambu Spesial',
            'category' => Umkm::CATEGORY_CRAFT,
        ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/index')
                ->has('umkms.data', 1)
                ->where('umkms.data.0.id', $craftMatch->id)
            )
            ->assertDontSee('Anyaman Kandidat Rahasia');

        $this->get(route('umkm.index', ['search' => '100%_tidak_cocok']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/index')
                ->has('umkms.data', 0)
            );

        // Kategori invalid dinormalisasi ke 'all'
        $this->get(route('umkm.index', ['category' => 'Kategori Palsu']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/index')
                ->where('filters.category', 'all')
            );
    }

    public function test_public_umkm_detail_allows_verified_umkm_and_returns_404_for_ineligible_or_missing_records(): void
    {
        $admin = User::factory()->admin()->create();

        $publicMain = Umkm::factory()->verified($admin)->withPublicContact('081234567890')->create([
            'name' => 'Toko Berkah Pepe',
            'slug' => 'toko-berkah-pepe',
            'category' => Umkm::CATEGORY_GROCERY,
            'short_description' => 'Toko sembako keluarga Desa Pepe.',
            'description' => "Menyediakan kebutuhan pokok warga sehari-hari.\nMelayani pembelian langsung di kios.",
            'address' => 'Jl. Raya Desa Pepe No. 5, Sedati',
            'google_maps_url' => 'https://maps.google.com/?q=-7.3812,112.7654',
            'sort_order' => 1,
        ]);

        for ($i = 1; $i <= 4; $i++) {
            Umkm::factory()->verified($admin)->create([
                'name' => "Toko Terkait {$i}",
                'slug' => "toko-terkait-{$i}",
                'category' => Umkm::CATEGORY_GROCERY,
                'sort_order' => $i + 1,
            ]);
        }

        // Record yang tidak boleh tampil di related maupun accessible lewat detail
        $candidate = Umkm::factory()->create([
            'slug' => 'kandidat-detail-terlarang',
            'category' => Umkm::CATEGORY_GROCERY,
        ]);
        $pending = Umkm::factory()->pendingConfirmation()->inVillageArea()->create([
            'slug' => 'pending-detail-terlarang',
            'category' => Umkm::CATEGORY_GROCERY,
        ]);
        $inactive = Umkm::factory()->verified($admin)->create([
            'slug' => 'nonaktif-detail-terlarang',
            'category' => Umkm::CATEGORY_GROCERY,
            'is_active' => false,
        ]);
        $outside = Umkm::factory()->verified($admin)->inVillageArea(false)->create([
            'slug' => 'luar-wilayah-detail-terlarang',
            'category' => Umkm::CATEGORY_GROCERY,
        ]);
        $trashed = Umkm::factory()->verified($admin)->create([
            'slug' => 'trashed-detail-terlarang',
            'category' => Umkm::CATEGORY_GROCERY,
        ]);
        $trashed->delete();

        $this->get(route('umkm.show', $publicMain->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/show')
                ->where('umkm.id', $publicMain->id)
                ->where('umkm.name', 'Toko Berkah Pepe')
                ->where('umkm.public_contact', '081234567890')
                ->where('umkm.is_contact_public', true)
                ->where('umkm.google_maps_url', 'https://maps.google.com/?q=-7.3812,112.7654')
                ->has('relatedUmkms', 3)
            );

        $this->get(route('umkm.show', 'slug-tidak-pernah-ada'))->assertNotFound();
        $this->get(route('umkm.show', $candidate->slug))->assertNotFound();
        $this->get(route('umkm.show', $pending->slug))->assertNotFound();
        $this->get(route('umkm.show', $inactive->slug))->assertNotFound();
        $this->get(route('umkm.show', $outside->slug))->assertNotFound();
        $this->get(route('umkm.show', $trashed->slug))->assertNotFound();
    }

    public function test_public_responses_protect_internal_fields_and_unconsented_contacts(): void
    {
        $admin = User::factory()->admin()->create();

        $hiddenContactUmkm = Umkm::factory()->verified($admin)->create([
            'name' => 'Laundry Rahasia Kontak',
            'slug' => 'laundry-rahasia-kontak',
            'source_contact' => '081999000111',
            'public_contact' => '081888777666',
            'is_contact_public' => false,
            'confirmation_note' => 'Catatan konfirmasi rahasia admin',
            'source_url' => 'https://internal.source.example/doc',
            'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
            'google_maps_url' => 'https://maps.google.com/?q=-7.38,112.76',
        ]);

        $this->get(route('umkm.show', $hiddenContactUmkm->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/show')
                ->where('umkm.public_contact', null)
                ->where('umkm.is_contact_public', false)
                ->where('umkm.google_maps_url', 'https://maps.google.com/?q=-7.38,112.76')
                ->missing('umkm.source_contact')
                ->missing('umkm.confirmation_note')
                ->missing('umkm.verified_by')
                ->missing('umkm.verified_at')
                ->missing('umkm.updated_by')
                ->missing('umkm.created_by')
                ->missing('umkm.discovery_source')
                ->missing('umkm.source_url')
                ->missing('umkm.source_checked_at')
            )
            ->assertDontSee('081999000111')
            ->assertDontSee('081888777666')
            ->assertDontSee('Catatan konfirmasi rahasia admin')
            ->assertDontSee('https://internal.source.example/doc');

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('welcome')
                ->has('homeUmkms', 1)
                ->where('homeUmkms.0.public_contact', null)
                ->missing('homeUmkms.0.source_contact')
                ->missing('homeUmkms.0.confirmation_note')
                ->missing('homeUmkms.0.verified_by')
                ->missing('homeUmkms.0.discovery_source')
            )
            ->assertDontSee('081999000111')
            ->assertDontSee('Catatan konfirmasi rahasia admin');
    }

    public function test_homepage_receives_maximum_four_eligible_umkms_and_empty_array_when_none_verified(): void
    {
        $admin = User::factory()->admin()->create();

        // Saat hanya ada kandidat / belum ada yang terverifikasi, beranda menerima array kosong tanpa data dummy
        Umkm::factory()->create(['name' => 'Kandidat Tidak Tayang']);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('welcome')
                ->has('homeUmkms', 0)
            )
            ->assertDontSee('Kandidat Tidak Tayang')
            ->assertDontSee('Usaha Olahan Camilan');

        for ($i = 1; $i <= 6; $i++) {
            Umkm::factory()->verified($admin)->create([
                'name' => sprintf('UMKM Beranda %02d', $i),
                'slug' => sprintf('umkm-beranda-%02d', $i),
                'sort_order' => $i,
            ]);
        }

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('welcome')
                ->has('homeUmkms', 4)
                ->where('homeUmkms.0.name', 'UMKM Beranda 01')
                ->where('homeUmkms.3.name', 'UMKM Beranda 04')
            );
    }

    public function test_public_umkm_cache_is_invalidated_when_status_changes_deactivated_deleted_or_restored(): void
    {
        Cache::flush();

        $admin = User::factory()->admin()->create();

        $umkm = Umkm::factory()->verified($admin)->create([
            'name' => 'Warung Dinamis Pepe',
            'slug' => 'warung-dinamis-pepe',
            'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
            'address' => 'Dusun Pepe RT 01',
            'short_description' => 'Warung makan keluarga.',
            'confirmation_note' => 'Terverifikasi resmi.',
            'village_area_verified' => true,
            'is_active' => true,
        ]);

        // Isi cache katalog, detail, dan beranda
        $this->get(route('umkm.index'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('umkms.data', 1));
        $this->get(route('umkm.show', $umkm->slug))->assertOk();
        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('homeUmkms', 1));

        // 1. Nonaktifkan lewat toggle-active -> langsung hilang dari katalog, detail (404), dan beranda
        $this->actingAs($admin)->patch(route('admin.umkm.toggle-active', $umkm))->assertSessionHasNoErrors();

        $this->get(route('umkm.index'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('umkms.data', 0));
        $this->get(route('umkm.show', $umkm->slug))->assertNotFound();
        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('homeUmkms', 0));

        // Aktifkan kembali -> tampil lagi
        $this->actingAs($admin)->patch(route('admin.umkm.toggle-active', $umkm))->assertSessionHasNoErrors();
        $this->get(route('umkm.index'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('umkms.data', 1));

        // 2. Unverify -> langsung hilang
        $this->actingAs($admin)->patch(route('admin.umkm.unverify', $umkm), ['confirmation_note' => 'Review ulang'])->assertSessionHasNoErrors();
        $this->get(route('umkm.index'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('umkms.data', 0));
        $this->get(route('umkm.show', $umkm->slug))->assertNotFound();

        // Verifikasi lagi lalu 3. Soft delete & restore -> tetap tersembunyi setelah delete maupun restore sebelum diverifikasi ulang
        $this->actingAs($admin)->patch(route('admin.umkm.verify', $umkm), ['confirmation_note' => 'Terverifikasi lagi'])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('homeUmkms', 1));

        $this->actingAs($admin)->delete(route('admin.umkm.destroy', $umkm))->assertRedirect();
        $this->get(route('umkm.index'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('umkms.data', 0));
        $this->get(route('umkm.show', $umkm->slug))->assertNotFound();

        $this->actingAs($admin)->post(route('admin.umkm.restore', $umkm->id))->assertRedirect();
        $this->get(route('umkm.index'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('umkms.data', 0));
        $this->get(route('umkm.show', $umkm->slug))->assertNotFound();
        $this->get(route('home'))->assertOk()->assertInertia(fn (Assert $page): Assert => $page->has('homeUmkms', 0));
    }
}
