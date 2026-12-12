<?php

namespace Tests\Feature;

use App\Enums\PotentialActivityStatus;
use App\Enums\PotentialSourceType;
use App\Enums\UserRole;
use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Services\Portal\PublicVillageProfileService;
use Database\Seeders\VillageProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicPortalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_and_village_profile_return_safe_fallbacks_when_database_is_empty(): void
    {
        $this->assertSame(0, VillageProfile::query()->count());

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->where('auth.user', null)
                ->where('portal.portal_name', 'PepePort')
                ->where('portal.portal_tagline', 'Smart Digital Village Portal')
                ->where('portal.village_name', 'Desa Pepe')
                ->where('portal.logo_url', null)
                ->where('portal.is_verified', false)
                ->where('portal.contact.office_address', null)
                ->where('portal.contact.service_hours', null)
                ->where('portal.contact.official_phone', null)
                ->where('portal.contact.official_email', null)
                ->where('homeProfile.portal_name', 'PepePort')
                ->where('homeProfile.hero_image_url', null)
                ->where('homeProfile.is_verified', false)
                ->where('homeProfile.area_size', null),
            );

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil-desa')
                ->where('villageProfile.portal_name', 'PepePort')
                ->where('villageProfile.village_name', 'Desa Pepe')
                ->where('villageProfile.is_verified', false)
                ->where('villageProfile.history_paragraphs', [])
                ->where('villageProfile.missions', [])
                ->where('villageProfile.public_facilities', [])
                ->where('villageProfile.office_address', null)
                ->has('officials', 0)
                ->has('potentials', 0),
            );

        // Pembacaan publik tidak boleh menyisipkan record ke database secara otomatis.
        $this->assertSame(0, VillageProfile::query()->count());
    }

    public function test_home_and_village_profile_render_verified_database_data_and_media_urls(): void
    {
        $admin = User::factory()->admin()->create();

        $profile = VillageProfile::factory()->verified($admin)->create([
            'portal_name' => 'PepeDigital',
            'portal_tagline' => 'Portal Resmi Warga',
            'logo_path' => 'portal/profil/logo-desa.png',
            'hero_subtitle' => 'Desa Pepe — Kab. Contoh',
            'hero_title' => 'Portal Pelayanan Desa Pepe Terintegrasi',
            'hero_description' => 'Deskripsi hero resmi dari database.',
            'hero_image_path' => 'portal/profil/hero-desa.webp',
            'hero_image_caption' => 'Pemandangan sawah Desa Pepe.',
            'village_name' => 'Desa Pepe Makmur',
            'district_name' => 'Kecamatan Karang',
            'regency_name' => 'Kabupaten Nusantara',
            'province_name' => 'Jawa Tengah',
            'region_code' => '33.10.01.2001',
            'postal_code' => '57481',
            'area_size' => '312 Ha',
            'population_summary' => '4.250 Jiwa',
            'territory_divisions' => '4 Dusun / 12 RW',
            'profile_hero_subtitle' => 'PROFIL RESMI DESA',
            'profile_hero_title' => 'Profil Lengkap Desa Pepe Makmur',
            'profile_hero_description' => 'Narasi profil hero terhubung ke database.',
            'history_title' => 'Sejarah Resmi Desa Pepe Makmur',
            'history_paragraphs' => ['Paragraf sejarah resmi pertama.'],
            'history_image_path' => 'portal/profil/sejarah.jpg',
            'vision_text' => 'Desa mandiri, transparan, dan sejahtera.',
            'missions' => [
                [
                    'code' => '01',
                    'title' => 'Pelayanan Cepat',
                    'description' => 'Digitalisasi layanan surat warga.',
                ],
            ],
            'public_facilities' => [
                [
                    'name' => 'Balai Desa Makmur',
                    'status' => 'Aktif melayani warga',
                ],
            ],
            'office_address' => 'Jl. Raya Desa Pepe No. 12',
            'service_hours' => 'Senin–Jumat 08.00–15.00 WIB',
            'official_phone' => '0272-555123',
            'official_email' => 'pemdes@pepe.desa.id',
            'map_latitude' => '-7.6543210',
            'map_longitude' => '110.6543210',
        ]);

        VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Budi Santoso',
            'role_title' => 'Kepala Desa',
            'category' => VillageOfficial::CATEGORY_LEADERSHIP,
            'scope' => 'Memimpin penyelenggaraan pemerintahan desa.',
            'photo_path' => 'portal/profil/perangkat/kades.png',
            'sort_order' => 1,
        ]);

        VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Wisata Agro Desa',
            'tag' => 'Pariwisata',
            'description' => 'Kawasan edukasi pertanian keluarga.',
            'image_path' => 'portal/profil/potensi/agro.webp',
            'link_url' => '/umkm',
            'link_label' => 'Lihat UMKM',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Konfirmasi Resmi Pemerintah Desa Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'sort_order' => 1,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->where('portal.portal_name', 'PepeDigital')
                ->where('portal.portal_tagline', 'Portal Resmi Warga')
                ->where('portal.logo_url', '/storage/portal/profil/logo-desa.png')
                ->where('portal.village_name', 'Desa Pepe Makmur')
                ->where('portal.is_verified', true)
                ->where('portal.contact.office_address', 'Jl. Raya Desa Pepe No. 12')
                ->where('portal.contact.service_hours', 'Senin–Jumat 08.00–15.00 WIB')
                ->where('portal.contact.official_phone', '0272-555123')
                ->where('portal.contact.official_email', 'pemdes@pepe.desa.id')
                ->where('homeProfile.hero_subtitle', 'Desa Pepe — Kab. Contoh')
                ->where('homeProfile.hero_title', 'Portal Pelayanan Desa Pepe Terintegrasi')
                ->where('homeProfile.hero_description', 'Deskripsi hero resmi dari database.')
                ->where('homeProfile.hero_image_url', '/storage/portal/profil/hero-desa.webp')
                ->where('homeProfile.hero_image_caption', 'Pemandangan sawah Desa Pepe.')
                ->where('homeProfile.area_size', '312 Ha')
                ->where('homeProfile.population_summary', '4.250 Jiwa'),
            );

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil-desa')
                ->where('villageProfile.profile_hero_subtitle', 'PROFIL RESMI DESA')
                ->where('villageProfile.profile_hero_title', 'Profil Lengkap Desa Pepe Makmur')
                ->where('villageProfile.district_name', 'Kecamatan Karang')
                ->where('villageProfile.regency_name', 'Kabupaten Nusantara')
                ->where('villageProfile.province_name', 'Jawa Tengah')
                ->where('villageProfile.region_code', '33.10.01.2001')
                ->where('villageProfile.postal_code', '57481')
                ->where('villageProfile.area_size', '312 Ha')
                ->where('villageProfile.population_summary', '4.250 Jiwa')
                ->where('villageProfile.territory_divisions', '4 Dusun / 12 RW')
                ->where('villageProfile.history_title', 'Sejarah Resmi Desa Pepe Makmur')
                ->where('villageProfile.history_paragraphs', ['Paragraf sejarah resmi pertama.'])
                ->where('villageProfile.history_image_url', '/storage/portal/profil/sejarah.jpg')
                ->where('villageProfile.vision_text', 'Desa mandiri, transparan, dan sejahtera.')
                ->where('villageProfile.missions.0.title', 'Pelayanan Cepat')
                ->where('villageProfile.public_facilities.0.name', 'Balai Desa Makmur')
                ->where('villageProfile.office_address', 'Jl. Raya Desa Pepe No. 12')
                ->where('villageProfile.official_phone', '0272-555123')
                ->where('villageProfile.official_email', 'pemdes@pepe.desa.id')
                ->where('villageProfile.map_latitude', '-7.6543210')
                ->where('villageProfile.map_longitude', '110.6543210')
                ->has('officials', 1)
                ->where('officials.0.name', 'Budi Santoso')
                ->where('officials.0.photo_url', '/storage/portal/profil/perangkat/kades.png')
                ->has('potentials', 1)
                ->where('potentials.0.title', 'Wisata Agro Desa')
                ->where('potentials.0.image_url', '/storage/portal/profil/potensi/agro.webp'),
            );
    }

    public function test_unverified_profile_is_withheld_from_official_public_fields(): void
    {
        VillageProfile::factory()->create([
            'portal_name' => 'PepePort Draft',
            'village_name' => 'Desa Pepe',
            'is_verified' => false,
            'district_name' => 'Kecamatan Draft',
            'area_size' => '999 Ha Draft',
            'population_summary' => '9.999 Jiwa Draft',
            'history_title' => 'Sejarah Draft Rahasia',
            'history_paragraphs' => ['Paragraf draft yang belum diverifikasi.'],
            'history_image_path' => 'portal/profil/draft-history.jpg',
            'vision_text' => 'Visi draft belum terverifikasi.',
            'missions' => [
                ['code' => '01', 'title' => 'Misi Draft', 'description' => 'Deskripsi draft.'],
            ],
            'public_facilities' => [
                ['name' => 'Fasilitas Draft', 'status' => 'Belum terverifikasi'],
            ],
            'office_address' => 'Jl. Draft Rahasia No. 99',
            'service_hours' => 'Senin 09.00 Draft',
            'official_phone' => '081111111111',
            'official_email' => 'draft@pepe.desa.id',
            'map_latitude' => '-7.1111111',
            'map_longitude' => '110.1111111',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('portal.portal_name', 'PepePort Draft')
                ->where('portal.is_verified', false)
                ->where('portal.contact.office_address', null)
                ->where('portal.contact.service_hours', null)
                ->where('portal.contact.official_phone', null)
                ->where('portal.contact.official_email', null)
                ->where('homeProfile.is_verified', false)
                ->where('homeProfile.district_name', null)
                ->where('homeProfile.area_size', null)
                ->where('homeProfile.population_summary', null)
                ->where('homeProfile.office_address', null),
            );

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('villageProfile.is_verified', false)
                ->where('villageProfile.district_name', null)
                ->where('villageProfile.area_size', null)
                ->where('villageProfile.population_summary', null)
                ->where('villageProfile.history_title', null)
                ->where('villageProfile.history_paragraphs', [])
                ->where('villageProfile.history_image_url', null)
                ->where('villageProfile.vision_text', null)
                ->where('villageProfile.missions', [])
                ->where('villageProfile.public_facilities', [])
                ->where('villageProfile.office_address', null)
                ->where('villageProfile.official_phone', null)
                ->where('villageProfile.official_email', null)
                ->where('villageProfile.map_latitude', null)
                ->where('villageProfile.map_longitude', null),
            );
    }

    public function test_inactive_unverified_and_soft_deleted_officials_and_potentials_are_excluded(): void
    {
        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create();

        // Pejabat: hanya aktif + terverifikasi yang boleh tampil.
        $visibleOfficial = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Pejabat Resmi',
            'role_title' => 'Kepala Desa',
            'is_active' => true,
        ]);

        VillageOfficial::factory()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Pejabat Belum Verifikasi',
            'is_active' => true,
            'is_verified' => false,
        ]);

        VillageOfficial::factory()->verified($admin)->inactive()->create([
            'village_profile_id' => $profile->id,
            'name' => 'Pejabat Nonaktif',
        ]);

        $deletedOfficial = VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Pejabat Terhapus',
            'is_active' => true,
        ]);
        $deletedOfficial->delete();

        // Potensi: hanya aktif + terverifikasi + metadata wajib & status layak yang boleh tampil.
        $visiblePotential = VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Resmi',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Konfirmasi Pemerintah Desa Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'is_active' => true,
        ]);

        VillagePotential::factory()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Belum Verifikasi',
            'is_active' => true,
            'is_verified' => false,
        ]);

        VillagePotential::factory()->verified($admin)->inactive()->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Nonaktif',
        ]);

        $deletedPotential = VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Potensi Terhapus',
            'is_active' => true,
        ]);
        $deletedPotential->delete();

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('officials', 1)
                ->where('officials.0.id', $visibleOfficial->id)
                ->where('officials.0.name', 'Pejabat Resmi')
                ->has('potentials', 1)
                ->where('potentials.0.id', $visiblePotential->id)
                ->where('potentials.0.title', 'Potensi Resmi'),
            );
    }

    public function test_admin_updates_invalidate_public_cache_and_warm_cache_avoids_repeated_queries(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $profile = VillageProfile::factory()->verified($admin)->create([
            'portal_name' => 'PepePort Awal',
            'hero_title' => 'Judul Awal',
            'village_name' => 'Desa Pepe',
        ]);

        // Kunjungan pertama mengisi cache.
        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('portal.portal_name', 'PepePort Awal')
                ->where('homeProfile.hero_title', 'Judul Awal'),
            );

        $this->assertTrue(Cache::has(PublicVillageProfileService::CACHE_KEY));

        // Kunjungan berikutnya dengan cache hangat tidak boleh mengeksekusi query profil/pejabat/potensi berulang.
        DB::enableQueryLog();
        $this->get(route('profil-desa'))->assertOk();
        $queries = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(fn (string $sql): bool => str_contains($sql, 'village_profiles')
                || str_contains($sql, 'village_officials')
                || str_contains($sql, 'village_potentials'));
        DB::disableQueryLog();

        $this->assertCount(0, $queries);

        // Perubahan profil dari admin langsung menginvalidasi cache dan tercermin di halaman publik.
        $this->actingAs($admin)
            ->post(route('admin.portal-settings.update'), [
                '_method' => 'put',
                'portal_name' => 'PepePort Terkini',
                'portal_tagline' => 'Portal Desa Terbaru',
                'logo' => UploadedFile::fake()->image('logo-baru.png', 120, 120),
                'hero_subtitle' => 'Subjudul Terbaru',
                'hero_title' => 'Judul Hero Terbaru',
                'hero_description' => 'Deskripsi Hero Terbaru',
                'village_name' => 'Desa Pepe Baru',
            ])
            ->assertRedirect(route('admin.portal-settings.edit'));

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('portal.portal_name', 'PepePort Terkini')
                ->where('homeProfile.hero_title', 'Judul Hero Terbaru')
                ->where('homeProfile.village_name', 'Desa Pepe Baru'),
            );

        // Penambahan & verifikasi pejabat baru juga langsung menginvalidasi cache.
        $this->actingAs($admin)
            ->post(route('admin.portal-settings.officials.store'), [
                'name' => 'Siti Aminah',
                'role_title' => 'Sekretaris Desa',
                'category' => VillageOfficial::CATEGORY_SECRETARIAT,
                'sort_order' => 1,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.portal-settings.edit'));

        $official = VillageOfficial::query()->where('village_profile_id', $profile->id)->firstOrFail();

        $this->actingAs($admin)
            ->patch(route('admin.portal-settings.officials.verify', $official))
            ->assertRedirect();

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('officials', 1)
                ->where('officials.0.name', 'Siti Aminah'),
            );
    }

    public function test_public_props_do_not_leak_audit_fields_and_preserve_auth_shared_props(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->withTwoFactor()->create([
            'name' => 'Warga Desa',
            'email' => 'warga.audit@example.com',
        ]);

        $profile = VillageProfile::factory()->verified($admin)->create([
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        VillageOfficial::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'name' => 'Kepala Desa',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        VillagePotential::factory()->verified($admin)->create([
            'village_profile_id' => $profile->id,
            'title' => 'Sentra Batik',
            'data_year' => 2026,
            'source_type' => PotentialSourceType::DirectVillageConfirmation,
            'source_name' => 'Konfirmasi Pemerintah Desa Pepe',
            'activity_status' => PotentialActivityStatus::ActiveConfirmed,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $forbiddenAuditKeys = [
            'verified_by',
            'verified_at',
            'created_by',
            'updated_by',
            'created_at',
            'updated_at',
            'deleted_at',
            'village_profile_id',
        ];

        $this->actingAs($warga)
            ->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(function (Assert $page) use ($warga, $forbiddenAuditKeys): void {
                $props = $page->toArray()['props'];

                $this->assertSame(
                    ['id', 'name', 'email', 'role', 'email_verified_at'],
                    array_keys($props['auth']['user'] ?? []),
                );
                $this->assertSame(UserRole::Warga->value, $props['auth']['user']['role']);
                $this->assertSame($warga->id, $props['auth']['user']['id']);

                foreach ($forbiddenAuditKeys as $auditKey) {
                    $this->assertArrayNotHasKey($auditKey, $props['portal']);
                    $this->assertArrayNotHasKey($auditKey, $props['villageProfile']);
                    $this->assertArrayNotHasKey($auditKey, $props['officials'][0]);
                    $this->assertArrayNotHasKey($auditKey, $props['potentials'][0]);
                }

                $this->assertArrayNotHasKey('id', $props['portal']);
                $this->assertArrayNotHasKey('id', $props['villageProfile']);
            });
    }

    public function test_seeded_official_profile_exposes_verified_facts_and_hides_unverified_sections(): void
    {
        $this->seed(VillageProfileSeeder::class);

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('welcome')
                ->where('portal.is_verified', true)
                ->where('portal.contact.office_address', 'Jalan H. Soelaiman No. 1, Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo')
                ->where('portal.contact.official_phone', '085179704781')
                ->where('portal.contact.official_email', 'pepe@sidoarjokab.go.id')
                ->where('portal.contact.official_instagram', 'https://www.instagram.com/pemdes_pepe')
                ->where('homeProfile.is_verified', true)
                ->where('homeProfile.district_name', 'Sedati')
                ->where('homeProfile.regency_name', 'Kabupaten Sidoarjo')
                ->where('homeProfile.province_name', 'Jawa Timur')
                ->where('homeProfile.area_size', null)
                ->where('homeProfile.population_summary', null)
                ->where('homeProfile.territory_divisions', null)
                ->where('homeProfile.service_hours', null),
            );

        $this->get(route('profil-desa'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('profil-desa')
                ->where('villageProfile.is_verified', true)
                ->where('villageProfile.region_code', '3515172002')
                ->where('villageProfile.postal_code', '61253')
                ->where('villageProfile.office_address', 'Jalan H. Soelaiman No. 1, Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo')
                ->where('villageProfile.official_phone', '085179704781')
                ->where('villageProfile.official_email', 'pepe@sidoarjokab.go.id')
                ->where('villageProfile.official_instagram', 'https://www.instagram.com/pemdes_pepe')
                ->where('villageProfile.map_latitude', '-7.4032283')
                ->where('villageProfile.map_longitude', '112.7683818')
                ->where('villageProfile.history_paragraphs', [])
                ->where('villageProfile.vision_text', null)
                ->where('villageProfile.missions', [])
                ->where('villageProfile.public_facilities', [])
                ->has('officials', 0)
                ->has('potentials', 0),
            );

        $this->assertGreaterThan(0, VillageOfficial::query()->count());
        $this->assertSame(0, VillageOfficial::query()->where('is_verified', true)->count());
        $this->assertGreaterThan(0, VillagePotential::query()->count());
        $this->assertSame(0, VillagePotential::query()->where('is_verified', true)->count());
    }
}
