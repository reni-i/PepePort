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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUmkmCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_umkm_index_with_search_filters_and_pagination(): void
    {
        $admin = User::factory()->admin()->create();

        for ($index = 1; $index <= 12; $index++) {
            Umkm::factory()->create([
                'name' => sprintf('Warung Umum %02d', $index),
                'slug' => sprintf('warung-umum-%02d', $index),
                'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
                'verification_status' => UmkmVerificationStatus::Candidate,
                'village_area_verified' => false,
                'is_active' => false,
                'sort_order' => $index + 10,
            ]);
        }

        $target = Umkm::factory()->verified()->create([
            'name' => 'Kerajinan Bambu Pepe Indah',
            'slug' => 'kerajinan-bambu-pepe-indah',
            'category' => Umkm::CATEGORY_CRAFT,
            'address' => 'Dusun Pepe Tengah RT 02 RW 01, Desa Pepe',
            'verification_status' => UmkmVerificationStatus::Verified,
            'village_area_verified' => true,
            'is_active' => true,
            'sort_order' => 1,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);

        // Halaman 1 & pagination (10 per halaman dari 13 item -> 2 halaman)
        $this->actingAs($admin)
            ->get(route('admin.umkm.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/umkm/index')
                ->has('umkms.data', 10)
                ->where('umkms.total', 13)
                ->where('umkms.last_page', 2)
                ->has('categories')
                ->has('verificationStatuses', 4)
            );

        // Filter gabungan search + category + verification_status + active_status + area_verified
        $this->actingAs($admin)
            ->get(route('admin.umkm.index', [
                'search' => 'Bambu Pepe',
                'category' => Umkm::CATEGORY_CRAFT,
                'verification_status' => UmkmVerificationStatus::Verified->value,
                'active_status' => 'active',
                'area_verified' => 'verified',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/umkm/index')
                ->has('umkms.data', 1)
                ->where('umkms.data.0.id', $target->id)
                ->where('umkms.data.0.name', 'Kerajinan Bambu Pepe Indah')
                ->where('filters.category', Umkm::CATEGORY_CRAFT)
                ->where('filters.verification_status', UmkmVerificationStatus::Verified->value)
                ->where('filters.active_status', 'active')
                ->where('filters.area_verified', 'verified')
            );

        // Pencarian karakter LIKE wildcard (`%`) harus di-escape dengan aman
        $this->actingAs($admin)
            ->get(route('admin.umkm.index', ['search' => '100%_tidak_ada']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/umkm/index')
                ->has('umkms.data', 0)
            );
    }

    public function test_admin_can_create_umkm_with_safe_defaults_auto_slug_and_optional_fields(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.umkm.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/umkm/create')
                ->has('categories')
                ->has('discoverySources')
                ->has('verificationStatuses', 4)
            );

        // Simpan kandidat minimal tanpa slug manual, tanpa kontak publik, tanpa opsional lain
        $this->actingAs($admin)
            ->post(route('admin.umkm.store'), [
                'name' => 'Kopi Sudut Desa Pepe',
                'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
                'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
                'source_contact' => '081234567890',
                'address' => '',
                'google_maps_url' => '',
            ])
            ->assertSessionHasNoErrors();

        $umkm = Umkm::query()->where('slug', 'kopi-sudut-desa-pepe')->firstOrFail();

        $this->assertSame(UmkmVerificationStatus::Candidate, $umkm->verification_status);
        $this->assertFalse($umkm->is_contact_public);
        $this->assertNull($umkm->public_contact);
        $this->assertSame('081234567890', $umkm->source_contact);
        $this->assertFalse($umkm->village_area_verified);
        $this->assertFalse($umkm->is_active);
        $this->assertNull($umkm->verified_by);
        $this->assertNull($umkm->verified_at);
        $this->assertSame($admin->id, $umkm->created_by);
        $this->assertSame($admin->id, $umkm->updated_by);
    }

    public function test_public_contact_is_required_when_contact_publication_is_enabled_and_never_copies_source_contact(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.umkm.store'), [
                'name' => 'Laundry Bersih Sedati',
                'slug' => 'laundry-bersih-sedati',
                'category' => Umkm::CATEGORY_SERVICE,
                'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
                'source_contact' => '081999888777',
                'is_contact_public' => true,
                'public_contact' => '',
            ])
            ->assertSessionHasErrors('public_contact');

        $this->assertDatabaseMissing('umkms', ['slug' => 'laundry-bersih-sedati']);

        // Saat public_contact diisi terpisah, source_contact dan public_contact tersimpan terpisah
        $this->actingAs($admin)
            ->post(route('admin.umkm.store'), [
                'name' => 'Laundry Bersih Sedati',
                'slug' => 'laundry-bersih-sedati',
                'category' => Umkm::CATEGORY_SERVICE,
                'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
                'source_contact' => '081999888777',
                'is_contact_public' => true,
                'public_contact' => '082111222333',
            ])
            ->assertSessionHasNoErrors();

        $created = Umkm::query()->where('slug', 'laundry-bersih-sedati')->firstOrFail();
        $this->assertTrue($created->is_contact_public);
        $this->assertSame('081999888777', $created->source_contact);
        $this->assertSame('082111222333', $created->public_contact);
    }

    public function test_admin_can_update_and_view_umkm_detail_including_internal_source_contact_and_notes(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Pemdes']);

        $umkm = Umkm::factory()->create([
            'name' => 'Toko Sembako Awal',
            'slug' => 'toko-sembako-awal',
            'category' => Umkm::CATEGORY_GROCERY,
            'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
            'source_contact' => '085511223344',
            'confirmation_note' => 'Catatan awal survei',
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.umkm.edit', $umkm))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/umkm/edit')
                ->where('umkm.id', $umkm->id)
                ->where('umkm.source_contact', '085511223344')
            );

        $this->actingAs($admin)
            ->put(route('admin.umkm.update', $umkm), [
                'name' => 'Toko Sembako Barokah',
                'slug' => 'toko-sembako-barokah',
                'category' => Umkm::CATEGORY_GROCERY,
                'short_description' => 'Menyediakan kebutuhan pokok harian warga Dusun Pepe.',
                'description' => 'Usaha ritel keluarga yang melayani kebutuhan rumah tangga.',
                'address' => 'Jl. Raya Pepe No. 12, Desa Pepe, Sedati',
                'google_maps_url' => 'https://maps.google.com/?q=-7.3811,112.7652',
                'source_contact' => '085511223344',
                'public_contact' => '081200003333',
                'is_contact_public' => true,
                'discovery_source' => Umkm::DISCOVERY_VILLAGE_GOVERNMENT,
                'source_url' => 'https://pepe-sedati.desa.id/umkm-barokah',
                'source_checked_at' => '2026-12-01',
                'confirmation_note' => 'Sudah dikonfirmasi perangkat dusun.',
                'village_area_verified' => true,
                'verification_status' => UmkmVerificationStatus::PendingConfirmation->value,
                'is_active' => false,
                'sort_order' => 5,
            ])
            ->assertRedirect(route('admin.umkm.show', $umkm))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get(route('admin.umkm.show', $umkm))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/umkm/show')
                ->where('umkm.name', 'Toko Sembako Barokah')
                ->where('umkm.slug', 'toko-sembako-barokah')
                ->where('umkm.source_contact', '085511223344')
                ->where('umkm.public_contact', '081200003333')
                ->where('umkm.is_contact_public', true)
                ->where('umkm.confirmation_note', 'Sudah dikonfirmasi perangkat dusun.')
                ->where('umkm.village_area_verified', true)
                ->where('umkm.source_checked_at', '2026-12-01')
                ->where('umkm.creator.name', 'Admin Pemdes')
                ->where('umkm.updater.name', 'Admin Pemdes')
            );
    }

    public function test_admin_can_soft_delete_and_restore_umkm_while_force_delete_is_denied(): void
    {
        $admin = User::factory()->admin()->create();
        $umkm = Umkm::factory()->create([
            'name' => 'Penjahit Rapi Pepe',
            'slug' => 'penjahit-rapi-pepe',
        ]);

        $this->assertFalse(Gate::forUser($admin)->allows('forceDelete', $umkm));

        $this->actingAs($admin)
            ->delete(route('admin.umkm.destroy', $umkm))
            ->assertRedirect(route('admin.umkm.index'));

        $this->assertSoftDeleted('umkms', ['id' => $umkm->id]);

        // Tersembunyi dari daftar aktif, tampil pada filter arsip terhapus
        $this->actingAs($admin)
            ->get(route('admin.umkm.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page->has('umkms.data', 0));

        $this->actingAs($admin)
            ->get(route('admin.umkm.index', ['active_status' => 'trashed']))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->has('umkms.data', 1)
                ->where('umkms.data.0.id', $umkm->id)
            );

        // Restore mengembalikan data dari arsip
        $this->actingAs($admin)
            ->post(route('admin.umkm.restore', $umkm->id))
            ->assertRedirect();

        $this->assertNotSoftDeleted('umkms', ['id' => $umkm->id]);
    }

    public function test_slug_uniqueness_validation_blocks_duplicates_and_allows_current_record_slug_on_update(): void
    {
        $admin = User::factory()->admin()->create();

        $first = Umkm::factory()->create([
            'name' => 'Depot Pertama',
            'slug' => 'depot-sama',
        ]);
        $second = Umkm::factory()->create([
            'name' => 'Depot Kedua',
            'slug' => 'depot-kedua',
        ]);

        // Duplikat saat store ditolak
        $this->actingAs($admin)
            ->post(route('admin.umkm.store'), [
                'name' => 'Depot Baru',
                'slug' => 'depot-sama',
                'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
                'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
            ])
            ->assertSessionHasErrors('slug');

        // Duplikat saat update ke slug milik UMKM lain ditolak
        $this->actingAs($admin)
            ->put(route('admin.umkm.update', $second), [
                'name' => 'Depot Kedua Diubah',
                'slug' => 'depot-sama',
                'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
                'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
            ])
            ->assertSessionHasErrors('slug');

        // Update dengan slug miliknya sendiri tetap diperbolehkan
        $this->actingAs($admin)
            ->put(route('admin.umkm.update', $first), [
                'name' => 'Depot Pertama Diperbarui',
                'slug' => 'depot-sama',
                'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
                'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
            ])
            ->assertSessionHasNoErrors();
    }

    public function test_non_admin_and_unauthenticated_users_cannot_access_admin_umkm_routes(): void
    {
        $warga = User::factory()->create();
        $unverifiedAdmin = User::factory()->admin()->unverified()->create();
        $umkm = Umkm::factory()->create();

        $requests = [
            ['get', route('admin.umkm.index'), []],
            ['get', route('admin.umkm.create'), []],
            ['post', route('admin.umkm.store'), ['name' => 'Ilegal']],
            ['get', route('admin.umkm.show', $umkm), []],
            ['get', route('admin.umkm.edit', $umkm), []],
            ['put', route('admin.umkm.update', $umkm), ['name' => 'Ilegal']],
            ['patch', route('admin.umkm.verify', $umkm), []],
            ['patch', route('admin.umkm.unverify', $umkm), []],
            ['patch', route('admin.umkm.update-status', $umkm), ['verification_status' => 'verified']],
            ['patch', route('admin.umkm.toggle-active', $umkm), []],
            ['delete', route('admin.umkm.destroy', $umkm), []],
            ['post', route('admin.umkm.restore', $umkm->id), []],
        ];

        foreach ($requests as [$method, $uri, $payload]) {
            $this->call($method, $uri, $payload)->assertRedirect(route('login'));
        }

        foreach ($requests as [$method, $uri, $payload]) {
            $this->actingAs($warga)->call($method, $uri, $payload)->assertForbidden();
        }

        $this->actingAs($unverifiedAdmin)
            ->get(route('admin.umkm.index'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verification_gate_rejects_uneligible_umkm_and_enforces_audit_trail_on_verify_and_unverify(): void
    {
        $admin = User::factory()->admin()->create();

        // 1. Kandidat dengan lokasi belum dikonfirmasi, alamat kosong, deskripsi kosong, catatan kosong -> gagal verify
        $incompleteUmkm = Umkm::factory()->create([
            'name' => 'Bakso Kandidat',
            'slug' => 'bakso-kandidat',
            'address' => null,
            'short_description' => null,
            'description' => null,
            'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
            'source_url' => null,
            'confirmation_note' => null,
            'village_area_verified' => false,
            'verification_status' => UmkmVerificationStatus::Candidate,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.umkm.verify', $incompleteUmkm))
            ->assertSessionHasErrors([
                'village_area_verified',
                'address',
                'short_description',
                'confirmation_note',
            ]);

        // Juga ditolak lewat update-status maupun store langsung sebagai verified
        $this->actingAs($admin)
            ->patch(route('admin.umkm.update-status', $incompleteUmkm), [
                'verification_status' => UmkmVerificationStatus::Verified->value,
            ])
            ->assertSessionHasErrors([
                'village_area_verified',
                'address',
                'short_description',
                'confirmation_note',
            ]);

        $this->actingAs($admin)
            ->post(route('admin.umkm.store'), [
                'name' => 'Langsung Verified Ilegal',
                'slug' => 'langsung-verified-ilegal',
                'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
                'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
                'village_area_verified' => false,
                'verification_status' => UmkmVerificationStatus::Verified->value,
            ])
            ->assertSessionHasErrors(['village_area_verified', 'verification_status']);

        $incompleteUmkm->refresh();
        $this->assertSame(UmkmVerificationStatus::Candidate, $incompleteUmkm->verification_status);
        $this->assertNull($incompleteUmkm->verified_by);
        $this->assertNull($incompleteUmkm->verified_at);

        // 2. Lengkapi syarat lokasi Desa Pepe + alamat + deskripsi + bukti -> verifikasi berhasil
        $eligibleUmkm = Umkm::factory()->pendingConfirmation()->create([
            'name' => 'Soto Ayam Sedati Pepe',
            'slug' => 'soto-ayam-sedati-pepe',
            'address' => 'Jl. Raya Desa Pepe RT 03 RW 02, Sedati',
            'short_description' => 'Warung soto ayam kampung khas warga Desa Pepe.',
            'discovery_source' => Umkm::DISCOVERY_MANUAL_ADMIN,
            'source_url' => null,
            'confirmation_note' => 'Catatan awal lapangan',
            'village_area_verified' => true,
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.umkm.verify', $eligibleUmkm), [
                'confirmation_note' => 'Terverifikasi oleh Sekretaris Desa pada survei 2026.',
                'activate' => true,
            ])
            ->assertSessionHasNoErrors();

        $eligibleUmkm->refresh();
        $this->assertSame(UmkmVerificationStatus::Verified, $eligibleUmkm->verification_status);
        $this->assertTrue($eligibleUmkm->village_area_verified);
        $this->assertTrue($eligibleUmkm->is_active);
        $this->assertSame($admin->id, $eligibleUmkm->verified_by);
        $this->assertNotNull($eligibleUmkm->verified_at);
        $this->assertSame('Terverifikasi oleh Sekretaris Desa pada survei 2026.', $eligibleUmkm->confirmation_note);

        // 3. Unverify membersihkan verified_by/verified_at, menonaktifkan is_active, dan menjaga/mengisi catatan
        $this->actingAs($admin)
            ->patch(route('admin.umkm.unverify', $eligibleUmkm), [
                'confirmation_note' => 'Perlu verifikasi ulang jam operasional usaha.',
            ])
            ->assertSessionHasNoErrors();

        $eligibleUmkm->refresh();
        $this->assertSame(UmkmVerificationStatus::PendingConfirmation, $eligibleUmkm->verification_status);
        $this->assertFalse($eligibleUmkm->is_active);
        $this->assertNull($eligibleUmkm->verified_by);
        $this->assertNull($eligibleUmkm->verified_at);
        $this->assertSame('Perlu verifikasi ulang jam operasional usaha.', $eligibleUmkm->confirmation_note);

        // 4. Ubah status via updateStatus ke inactive_or_invalid juga menonaktifkan is_active dan menjaga audit
        $this->actingAs($admin)
            ->patch(route('admin.umkm.verify', $eligibleUmkm))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->patch(route('admin.umkm.update-status', $eligibleUmkm), [
                'verification_status' => UmkmVerificationStatus::InactiveOrInvalid->value,
                'confirmation_note' => 'Lokasi ternyata berada di luar batas Desa Pepe.',
            ])
            ->assertSessionHasNoErrors();

        $eligibleUmkm->refresh();
        $this->assertSame(UmkmVerificationStatus::InactiveOrInvalid, $eligibleUmkm->verification_status);
        $this->assertFalse($eligibleUmkm->is_active);
        $this->assertNull($eligibleUmkm->verified_by);
        $this->assertNull($eligibleUmkm->verified_at);
        $this->assertSame('Lokasi ternyata berada di luar batas Desa Pepe.', $eligibleUmkm->confirmation_note);
    }

    public function test_public_umkm_routes_only_expose_verified_public_fields_and_never_leak_internal_contacts(): void
    {
        $admin = User::factory()->admin()->create();

        $publicUmkm = Umkm::factory()->verified($admin)->create([
            'name' => 'UMKM Terverifikasi Tanpa Kontak Publik',
            'slug' => 'umkm-terverifikasi-tanpa-kontak-publik',
            'source_contact' => '081111999000',
            'public_contact' => '081222333444',
            'is_contact_public' => false,
            'confirmation_note' => 'Catatan internal verifikator saja',
        ]);

        Umkm::factory()->create([
            'name' => 'UMKM Kandidat Tersembunyi',
            'slug' => 'umkm-kandidat-tersembunyi',
            'source_contact' => '081555666777',
            'confirmation_note' => 'Catatan kandidat rahasia',
        ]);

        $indexResponse = $this->get(route('umkm.index'));
        $indexResponse->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/index')
                ->has('umkms.data', 1)
                ->where('umkms.data.0.id', $publicUmkm->id)
                ->where('umkms.data.0.public_contact', null)
                ->where('umkms.data.0.is_contact_public', false)
                ->missing('umkms.data.0.source_contact')
                ->missing('umkms.data.0.confirmation_note')
                ->missing('umkms.data.0.discovery_source')
                ->missing('umkms.data.0.verified_by')
            )
            ->assertDontSee('UMKM Kandidat Tersembunyi')
            ->assertDontSee('081111999000')
            ->assertDontSee('081222333444')
            ->assertDontSee('Catatan internal verifikator saja')
            ->assertDontSee('Catatan kandidat rahasia');

        $showResponse = $this->get(route('umkm.show', $publicUmkm->slug));
        $showResponse->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/show')
                ->where('umkm.slug', $publicUmkm->slug)
                ->where('umkm.public_contact', null)
                ->missing('umkm.source_contact')
                ->missing('umkm.confirmation_note')
                ->missing('umkm.verified_by')
            )
            ->assertDontSee('081111999000')
            ->assertDontSee('081222333444');

        $this->get(route('umkm.show', 'umkm-kandidat-tersembunyi'))->assertNotFound();
    }

    public function test_admin_can_manage_village_potential_metadata_and_preserve_legacy_seeded_potentials(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed(VillageProfileSeeder::class);

        $profile = VillageProfile::query()->firstOrFail();
        $seededPotentials = VillagePotential::query()
            ->where('village_profile_id', $profile->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertCount(3, $seededPotentials);

        // Portal settings menampilkan opsi source type & activity status beserta metadata potensi
        $this->actingAs($admin)
            ->get(route('admin.portal-settings.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/portal-settings/index')
                ->has('potentials', 3)
                ->has('potentialSourceTypes', count(PotentialSourceType::cases()))
                ->has('potentialActivityStatuses', count(PotentialActivityStatus::cases()))
            );

        // Tambah potensi baru dengan seluruh metadata Tahap 8D-10A
        $this->actingAs($admin)
            ->post(route('admin.portal-settings.potentials.store'), [
                'title' => 'Budidaya Bandeng & Udang Tambak',
                'tag' => 'Perikanan Tambak',
                'description' => 'Data luas tambak payau dan komoditas perikanan wilayah Kecamatan Sedati.',
                'data_year' => 2023,
                'publication_year' => 2024,
                'source_name' => 'BPS Kabupaten Sidoarjo — Kecamatan Sedati Dalam Angka 2024',
                'source_type' => PotentialSourceType::OfficialStatistics->value,
                'source_url' => 'https://sidoarjokab.bps.go.id',
                'activity_status' => PotentialActivityStatus::ActiveConfirmed->value,
                'confirmation_note' => 'Angka tahun 2023 merupakan agregat kecamatan; data spesifik Desa Pepe menunggu konfirmasi Pemdes.',
                'sort_order' => 4,
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.portal-settings.edit'));

        $createdPotential = VillagePotential::query()
            ->where('title', 'Budidaya Bandeng & Udang Tambak')
            ->firstOrFail();

        $this->assertSame(2023, $createdPotential->data_year);
        $this->assertSame(2024, $createdPotential->publication_year);
        $this->assertSame(
            'BPS Kabupaten Sidoarjo — Kecamatan Sedati Dalam Angka 2024',
            $createdPotential->source_name,
        );
        $this->assertSame(PotentialSourceType::OfficialStatistics, $createdPotential->source_type);
        $this->assertSame('https://sidoarjokab.bps.go.id', $createdPotential->source_url);
        $this->assertSame(PotentialActivityStatus::ActiveConfirmed, $createdPotential->activity_status);
        $this->assertFalse($createdPotential->is_verified);

        // Update metadata pada salah satu data potensi lama tanpa merusak is_verified/is_active
        $legacyPotential = $seededPotentials->firstOrFail();
        $originalVerifiedFlag = $legacyPotential->is_verified;
        $originalActiveFlag = $legacyPotential->is_active;

        $this->actingAs($admin)
            ->put(route('admin.portal-settings.potentials.update', $legacyPotential), [
                'title' => $legacyPotential->title,
                'tag' => $legacyPotential->tag,
                'description' => $legacyPotential->description,
                'data_year' => 2021,
                'publication_year' => 2022,
                'source_name' => 'Laporan Pengabdian Masyarakat Universitas (2022)',
                'source_type' => PotentialSourceType::CommunityServicePublication->value,
                'source_url' => 'https://example.ac.id/pengabdian-pepe',
                'activity_status' => PotentialActivityStatus::Historical->value,
                'confirmation_note' => 'Data historis sebelum penataan data potensi terbaru.',
                'sort_order' => $legacyPotential->sort_order,
                'is_active' => $originalActiveFlag,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.portal-settings.edit'));

        $legacyPotential->refresh();
        $this->assertSame($originalVerifiedFlag, $legacyPotential->is_verified);
        $this->assertSame($originalActiveFlag, $legacyPotential->is_active);
        $this->assertSame(2021, $legacyPotential->data_year);
        $this->assertSame(PotentialSourceType::CommunityServicePublication, $legacyPotential->source_type);
        $this->assertSame(PotentialActivityStatus::Historical, $legacyPotential->activity_status);

        // Validasi metadata potensi: data_year dan publication_year harus masuk akal
        $this->actingAs($admin)
            ->post(route('admin.portal-settings.potentials.store'), [
                'title' => 'Potensi Tahun Tidak Valid',
                'tag' => 'Uji',
                'description' => 'Deskripsi uji validasi tahun.',
                'data_year' => 1800,
                'source_url' => 'bukan-url-valid',
            ])
            ->assertSessionHasErrors(['data_year', 'source_url']);
    }

    public function test_restoring_verified_umkm_demotes_to_pending_confirmation_and_keeps_it_non_active_until_reverified(): void
    {
        $admin = User::factory()->admin()->create();

        $verifiedUmkm = Umkm::factory()->verified($admin)->create([
            'name' => 'Katering Amanah Pepe',
            'slug' => 'katering-amanah-pepe',
            'address' => 'Dusun Pepe RT 01 RW 01, Desa Pepe',
            'short_description' => 'Layanan katering rumahan warga Desa Pepe.',
            'confirmation_note' => 'Terverifikasi resmi sebelum diarsipkan.',
            'village_area_verified' => true,
            'is_active' => true,
        ]);

        $this->assertTrue($verifiedUmkm->isPubliclyVisible());

        // Soft delete langsung menonaktifkan status aktif dan menyembunyikan dari akses normal
        $this->actingAs($admin)
            ->delete(route('admin.umkm.destroy', $verifiedUmkm))
            ->assertRedirect(route('admin.umkm.index'));

        $this->assertSoftDeleted('umkms', ['id' => $verifiedUmkm->id]);
        $trashedRecord = Umkm::withTrashed()->findOrFail($verifiedUmkm->id);
        $this->assertFalse($trashedRecord->is_active);

        $this->actingAs($admin)
            ->get(route('admin.umkm.show', $verifiedUmkm->id))
            ->assertNotFound();

        // Restore harus me-reset status ke aman (pending_confirmation, is_active = false, verified_by/at null)
        $this->actingAs($admin)
            ->post(route('admin.umkm.restore', $verifiedUmkm->id))
            ->assertRedirect();

        $restored = Umkm::query()->findOrFail($verifiedUmkm->id);
        $this->assertSame(UmkmVerificationStatus::PendingConfirmation, $restored->verification_status);
        $this->assertFalse($restored->is_active);
        $this->assertNull($restored->verified_by);
        $this->assertNull($restored->verified_at);
        $this->assertFalse($restored->isPubliclyVisible());
        $this->assertSame(0, Umkm::query()->publiclyVisible()->count());
    }

    public function test_toggle_active_store_and_update_cannot_activate_unverified_or_non_village_umkm(): void
    {
        $admin = User::factory()->admin()->create();

        // Store kandidat dengan is_active=true tetap dipaksa false
        $this->actingAs($admin)
            ->post(route('admin.umkm.store'), [
                'name' => 'Bengkel Kandidat Uji',
                'slug' => 'bengkel-kandidat-uji',
                'category' => Umkm::CATEGORY_SERVICE,
                'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
                'verification_status' => UmkmVerificationStatus::Candidate->value,
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();

        $candidate = Umkm::query()->where('slug', 'bengkel-kandidat-uji')->firstOrFail();
        $this->assertFalse($candidate->is_active);

        // toggle-active tidak boleh menyalakan kandidat yang belum terverifikasi
        $this->actingAs($admin)
            ->patch(route('admin.umkm.toggle-active', $candidate))
            ->assertSessionHasErrors('is_active');

        $this->assertFalse($candidate->fresh()?->is_active);

        // UMKM terverifikasi namun village_area_verified=false juga tidak boleh diaktifkan
        $outsideVillage = Umkm::factory()->verified($admin)->inVillageArea(false)->create([
            'slug' => 'luar-wilayah-pepe',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.umkm.toggle-active', $outsideVillage))
            ->assertSessionHasErrors('is_active');

        $this->assertFalse($outsideVillage->fresh()?->is_active);

        // Menurunkan status verified -> pending_confirmation lewat update() wajib mematikan is_active dan membersihkan metadata verifikasi
        $verified = Umkm::factory()->verified($admin)->create([
            'name' => 'Warung Kopi Resmi',
            'slug' => 'warung-kopi-resmi',
            'address' => 'Dusun Pepe RT 02',
            'short_description' => 'Kedai kopi lokal.',
            'confirmation_note' => 'Sudah dikonfirmasi.',
            'village_area_verified' => true,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.umkm.update', $verified), [
                'name' => 'Warung Kopi Resmi',
                'slug' => 'warung-kopi-resmi',
                'category' => $verified->category,
                'short_description' => $verified->short_description,
                'address' => $verified->address,
                'discovery_source' => $verified->discovery_source,
                'confirmation_note' => 'Ditinjau ulang sementara.',
                'village_area_verified' => true,
                'verification_status' => UmkmVerificationStatus::PendingConfirmation->value,
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();

        $demoted = $verified->fresh();
        $this->assertNotNull($demoted);
        $this->assertSame(UmkmVerificationStatus::PendingConfirmation, $demoted->verification_status);
        $this->assertFalse($demoted->is_active);
        $this->assertNull($demoted->verified_by);
        $this->assertNull($demoted->verified_at);
    }

    public function test_unverify_validates_reason_length_and_clears_verification_metadata(): void
    {
        $admin = User::factory()->admin()->create();
        $verified = Umkm::factory()->verified($admin)->create([
            'slug' => 'umkm-validasi-unverify',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.umkm.unverify', $verified), [
                'confirmation_note' => str_repeat('a', 2001),
            ])
            ->assertSessionHasErrors('confirmation_note');

        $fresh = $verified->fresh();
        $this->assertNotNull($fresh);
        $this->assertSame(UmkmVerificationStatus::Verified, $fresh->verification_status);
        $this->assertTrue($fresh->is_active);
    }

    public function test_umkm_model_serialization_and_contact_consent_prevent_internal_and_unconsented_data_leaks(): void
    {
        $admin = User::factory()->admin()->create();

        $umkm = Umkm::factory()->verified($admin)->create([
            'name' => 'Konveksi Maju Pepe',
            'slug' => 'konveksi-maju-pepe',
            'address' => 'Dusun Pepe Tengah RT 01',
            'short_description' => 'Konveksi seragam dan busana kerja warga Desa Pepe.',
            'source_contact' => '081999111222',
            'public_contact' => '082222333444',
            'is_contact_public' => true,
            'source_url' => 'https://maps.google.com/?q=internal-survey',
            'confirmation_note' => 'Nomor pribadi pemilik hanya untuk internal admin.',
            'village_area_verified' => true,
            'is_active' => true,
        ]);

        // Serialisasi langsung model ($umkm->toArray()) tidak boleh menyertakan field internal
        $serializedModel = $umkm->toArray();
        $this->assertArrayNotHasKey('source_contact', $serializedModel);
        $this->assertArrayNotHasKey('confirmation_note', $serializedModel);
        $this->assertArrayNotHasKey('source_url', $serializedModel);
        $this->assertArrayNotHasKey('source_checked_at', $serializedModel);
        $this->assertArrayNotHasKey('verified_by', $serializedModel);
        $this->assertArrayNotHasKey('verified_at', $serializedModel);
        $this->assertArrayNotHasKey('created_by', $serializedModel);
        $this->assertArrayNotHasKey('updated_by', $serializedModel);

        // Ketika is_contact_public = true dan layak tayang, toPublicCatalogArray mengembalikan public_contact saja
        $publicPayload = $umkm->toPublicCatalogArray();
        $this->assertSame('082222333444', $publicPayload['public_contact']);
        $this->assertTrue($publicPayload['is_contact_public']);
        $this->assertArrayNotHasKey('source_contact', $publicPayload);
        $this->assertArrayNotHasKey('confirmation_note', $publicPayload);

        // Ketika persetujuan publikasi kontak dimatikan via admin update, kontak publik langsung tersembunyi
        $this->actingAs($admin)
            ->put(route('admin.umkm.update', $umkm), [
                'name' => $umkm->name,
                'slug' => $umkm->slug,
                'category' => $umkm->category,
                'short_description' => $umkm->short_description,
                'address' => $umkm->address,
                'source_contact' => '081999111222',
                'public_contact' => '082222333444',
                'is_contact_public' => false,
                'discovery_source' => $umkm->discovery_source,
                'confirmation_note' => $umkm->confirmation_note,
                'village_area_verified' => true,
                'verification_status' => UmkmVerificationStatus::Verified->value,
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors();

        $updated = $umkm->fresh();
        $this->assertNotNull($updated);
        $this->assertFalse($updated->is_contact_public);
        $this->assertNull($updated->visiblePublicContact());
        $this->assertNull($updated->toPublicCatalogArray()['public_contact']);
        $this->assertFalse($updated->toPublicCatalogArray()['is_contact_public']);

        // Daftar index admin juga tidak menyertakan source_contact atau confirmation_note
        $this->actingAs($admin)
            ->get(route('admin.umkm.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('admin/umkm/index')
                ->has('umkms.data', 1)
                ->missing('umkms.data.0.source_contact')
                ->missing('umkms.data.0.confirmation_note')
            );
    }

    public function test_admin_can_upload_replace_and_remove_umkm_image_with_illustration_label_and_social_url(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $firstImage = UploadedFile::fake()->image('kue-lapis.jpg', 800, 500);

        $this->actingAs($admin)->post(route('admin.umkm.store'), [
            'name' => 'Kue Lapis Bu Sari Pepe',
            'slug' => 'kue-lapis-bu-sari-pepe',
            'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
            'short_description' => '<p>Jajanan basah rumahan <strong>Desa Pepe</strong>.</p><script>alert(1)</script>',
            'description' => '<p>Menyediakan aneka kue lapis dan jajanan pasar.</p><script>evil()</script>',
            'address' => 'Dusun Pepe Tengah RT 02, Desa Pepe',
            'social_url' => 'https://instagram.com/kuelapis.busari',
            'discovery_source' => Umkm::DISCOVERY_VILLAGE_GOVERNMENT,
            'confirmation_note' => 'Sudah dikonfirmasi perangkat dusun.',
            'village_area_verified' => true,
            'verification_status' => UmkmVerificationStatus::Verified->value,
            'is_active' => true,
            'is_featured' => true,
            'image' => $firstImage,
            'image_attribution' => 'Ilustrasi oleh Koleksi Terbuka',
            'image_source_url' => 'https://commons.wikimedia.org/wiki/File:Example.jpg',
            'is_image_illustration' => true,
        ])->assertSessionHasNoErrors();

        $umkm = Umkm::query()->where('slug', 'kue-lapis-bu-sari-pepe')->firstOrFail();
        $firstImagePath = $umkm->image_path;

        $this->assertNotNull($firstImagePath);
        Storage::disk('public')->assertExists($firstImagePath);
        $this->assertTrue($umkm->is_image_illustration);
        $this->assertTrue($umkm->is_featured);
        $this->assertSame('https://instagram.com/kuelapis.busari', $umkm->social_url);
        $this->assertStringNotContainsString('<script', (string) $umkm->short_description);
        $this->assertStringNotContainsString('<script', (string) $umkm->description);
        $this->assertSame('Jajanan basah rumahan Desa Pepe.', $umkm->short_description);

        $this->get(route('umkm.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/index')
                ->where('umkms.data.0.slug', $umkm->slug)
                ->where('umkms.data.0.is_image_illustration', true)
                ->where('umkms.data.0.social_url', 'https://instagram.com/kuelapis.busari'),
            );

        $this->get(route('umkm.show', $umkm->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('public/umkm/show')
                ->where('umkm.image_attribution', 'Ilustrasi oleh Koleksi Terbuka')
                ->where('umkm.is_image_illustration', true)
                ->where('umkm.social_url', 'https://instagram.com/kuelapis.busari'),
            );

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('welcome')
                ->where('homeUmkms.0.slug', $umkm->slug),
            );

        // Replace image on update removes unreferenced previous file
        $replacement = UploadedFile::fake()->image('kue-lapis-asli.webp', 900, 600);

        $this->actingAs($admin)->put(route('admin.umkm.update', $umkm), [
            'name' => $umkm->name,
            'slug' => $umkm->slug,
            'category' => $umkm->category,
            'short_description' => $umkm->short_description,
            'description' => $umkm->description,
            'address' => $umkm->address,
            'social_url' => $umkm->social_url,
            'discovery_source' => $umkm->discovery_source,
            'confirmation_note' => $umkm->confirmation_note,
            'village_area_verified' => true,
            'verification_status' => UmkmVerificationStatus::Verified->value,
            'is_active' => true,
            'is_featured' => false,
            'image' => $replacement,
            'is_image_illustration' => false,
        ])->assertSessionHasNoErrors();

        $updated = $umkm->fresh();
        $this->assertNotNull($updated);
        $this->assertNotSame($firstImagePath, $updated->image_path);
        $this->assertFalse($updated->is_image_illustration);
        $this->assertFalse($updated->is_featured);
        Storage::disk('public')->assertMissing($firstImagePath);
        Storage::disk('public')->assertExists((string) $updated->image_path);

        // Remove image clears image_path, attribution, and deletes unused file
        $secondImagePath = (string) $updated->image_path;

        $this->actingAs($admin)->put(route('admin.umkm.update', $updated), [
            'name' => $updated->name,
            'slug' => $updated->slug,
            'category' => $updated->category,
            'short_description' => $updated->short_description,
            'description' => $updated->description,
            'address' => $updated->address,
            'discovery_source' => $updated->discovery_source,
            'confirmation_note' => $updated->confirmation_note,
            'village_area_verified' => true,
            'verification_status' => UmkmVerificationStatus::Verified->value,
            'is_active' => true,
            'remove_image' => true,
        ])->assertSessionHasNoErrors();

        $cleared = $updated->fresh();
        $this->assertNotNull($cleared);
        $this->assertNull($cleared->image_path);
        $this->assertNull($cleared->image_attribution);
        Storage::disk('public')->assertMissing($secondImagePath);
    }
}
