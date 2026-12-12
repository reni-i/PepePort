<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Services\Media\PublicImageStorage;
use Database\Seeders\VillageProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class AdminPortalSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_warga_unverified_admin_and_unknown_roles_cannot_access_portal_settings_endpoints(): void
    {
        $this->seed(VillageProfileSeeder::class);

        $official = VillageOfficial::query()->firstOrFail();
        $potential = VillagePotential::query()->firstOrFail();

        $trashedOfficial = VillageOfficial::factory()->create([
            'village_profile_id' => $official->village_profile_id,
        ]);
        $trashedOfficial->delete();

        $trashedPotential = VillagePotential::factory()->create([
            'village_profile_id' => $potential->village_profile_id,
        ]);
        $trashedPotential->delete();

        // Guest -> login
        $this->get(route('admin.portal-settings.edit'))->assertRedirect(route('login'));
        $this->put(route('admin.portal-settings.update'), [])->assertRedirect(route('login'));
        $this->patch(route('admin.portal-settings.verify'))->assertRedirect(route('login'));
        $this->patch(route('admin.portal-settings.unverify'))->assertRedirect(route('login'));
        $this->post(route('admin.portal-settings.officials.store'), [])->assertRedirect(route('login'));
        $this->put(route('admin.portal-settings.officials.update', $official), [])->assertRedirect(route('login'));
        $this->patch(route('admin.portal-settings.officials.verify', $official))->assertRedirect(route('login'));
        $this->delete(route('admin.portal-settings.officials.destroy', $official))->assertRedirect(route('login'));
        $this->post(route('admin.portal-settings.officials.restore', $trashedOfficial))->assertRedirect(route('login'));
        $this->post(route('admin.portal-settings.potentials.store'), [])->assertRedirect(route('login'));
        $this->put(route('admin.portal-settings.potentials.update', $potential), [])->assertRedirect(route('login'));
        $this->delete(route('admin.portal-settings.potentials.destroy', $potential))->assertRedirect(route('login'));
        $this->post(route('admin.portal-settings.potentials.restore', $trashedPotential))->assertRedirect(route('login'));

        // Unverified admin -> verification.notice
        $unverifiedAdmin = User::factory()->admin()->unverified()->create();
        $this->actingAs($unverifiedAdmin)->get(route('admin.portal-settings.edit'))->assertRedirect(route('verification.notice'));
        $this->actingAs($unverifiedAdmin)->patch(route('admin.portal-settings.verify'))->assertRedirect(route('verification.notice'));

        // Warga & unknown role -> 403
        $warga = User::factory()->warga()->create();
        $unknownRole = User::factory()->warga()->create();
        DB::table('users')->where('id', $unknownRole->id)->update(['role' => 'operator_tidak_sah']);
        $unknownRole = $unknownRole->fresh();
        $this->assertNotNull($unknownRole);

        foreach ([$warga, $unknownRole] as $blockedUser) {
            $this->actingAs($blockedUser)->get(route('admin.portal-settings.edit'))->assertForbidden();
            $this->actingAs($blockedUser)->put(route('admin.portal-settings.update'), [])->assertForbidden();
            $this->actingAs($blockedUser)->patch(route('admin.portal-settings.verify'))->assertForbidden();
            $this->actingAs($blockedUser)->patch(route('admin.portal-settings.unverify'))->assertForbidden();
            $this->actingAs($blockedUser)->post(route('admin.portal-settings.officials.store'), [])->assertForbidden();
            $this->actingAs($blockedUser)->put(route('admin.portal-settings.officials.update', $official), [])->assertForbidden();
            $this->actingAs($blockedUser)->patch(route('admin.portal-settings.officials.verify', $official))->assertForbidden();
            $this->actingAs($blockedUser)->patch(route('admin.portal-settings.officials.toggle-active', $official))->assertForbidden();
            $this->actingAs($blockedUser)->delete(route('admin.portal-settings.officials.destroy', $official))->assertForbidden();
            $this->actingAs($blockedUser)->post(route('admin.portal-settings.officials.restore', $trashedOfficial))->assertForbidden();
            $this->actingAs($blockedUser)->post(route('admin.portal-settings.potentials.store'), [])->assertForbidden();
            $this->actingAs($blockedUser)->put(route('admin.portal-settings.potentials.update', $potential), [])->assertForbidden();
            $this->actingAs($blockedUser)->patch(route('admin.portal-settings.potentials.verify', $potential))->assertForbidden();
            $this->actingAs($blockedUser)->delete(route('admin.portal-settings.potentials.destroy', $potential))->assertForbidden();
            $this->actingAs($blockedUser)->post(route('admin.portal-settings.potentials.restore', $trashedPotential))->assertForbidden();
        }
    }

    public function test_admin_can_access_singleton_portal_settings_and_update_without_duplication_or_audit_spoofing(): void
    {
        $admin = User::factory()->admin()->create();
        $spoofUser = User::factory()->warga()->create();

        // Membuka halaman berkali-kali selalu memakai singleton yang sama (1 profil, 7 slot jabatan, 3 potensi)
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $this->actingAs($admin)
                ->get(route('admin.portal-settings.edit'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('admin/portal-settings/index')
                    ->where('profile.portal_name', 'PepePort')
                    ->has('officials', 7)
                    ->has('potentials', 3),
                );
        }

        $this->assertDatabaseCount('village_profiles', 1);
        $this->assertDatabaseCount('village_officials', 7);
        $this->assertDatabaseCount('village_potentials', 3);

        VillageProfile::query()->firstOrFail()->forceFill([
            'is_verified' => false,
            'verified_by' => null,
            'verified_at' => null,
        ])->save();

        // Update profil + spoofing field audit/verifikasi -> ditolak/diabaikan oleh server
        $this->actingAs($admin)
            ->put(route('admin.portal-settings.update'), [
                'portal_name' => '  PepePort Resmi  ',
                'portal_tagline' => ' Portal Resmi Desa Pepe ',
                'hero_subtitle' => 'Desa Pepe — Portal Digital',
                'hero_title' => 'Informasi & Layanan Desa Pepe',
                'hero_description' => 'Deskripsi terbaru portal desa.',
                'village_name' => 'Desa Pepe',
                'district_name' => 'Kecamatan Sedati',
                'regency_name' => 'Kabupaten Sidoarjo',
                'province_name' => 'Jawa Timur',
                'region_code' => '35.15.17.2001',
                'postal_code' => '61253',
                'area_size' => '3,5 km²',
                'population_summary' => '4.200 Jiwa',
                'territory_divisions' => '3 Dusun / 6 RW / 18 RT',
                'history_paragraphs' => ['Paragraf sejarah pertama.', '   ', 'Paragraf sejarah kedua.'],
                'vision_text' => 'Visi terbaru desa.',
                'missions' => [
                    ['code' => '01', 'title' => 'Layanan Cepat', 'description' => 'Pelayanan terpadu warga.'],
                ],
                'public_facilities' => [
                    ['name' => 'Balai Desa Pepe', 'status' => 'Aktif melayani'],
                ],
                'office_address' => 'Jl. Raya Desa Pepe No. 1',
                'service_hours' => 'Senin–Jumat 08.00–15.00 WIB',
                'official_phone' => '031-8910000',
                'official_email' => 'pemdes@pepe.desa.id',
                'official_instagram' => 'https://www.instagram.com/pemdes_pepe_uji',
                'map_latitude' => '-7.3812345',
                'map_longitude' => '112.7654321',
                'is_verified' => true,
                'verified_by' => $spoofUser->id,
                'verified_at' => '2026-01-01 00:00:00',
                'created_by' => $spoofUser->id,
                'updated_by' => $spoofUser->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.portal-settings.edit'));

        $this->assertDatabaseCount('village_profiles', 1);

        $profile = VillageProfile::query()->firstOrFail();
        $this->assertSame('PepePort Resmi', $profile->portal_name);
        $this->assertSame('61253', $profile->postal_code);
        $this->assertSame('https://www.instagram.com/pemdes_pepe_uji', $profile->official_instagram);
        $this->assertSame(['Paragraf sejarah pertama.', 'Paragraf sejarah kedua.'], $profile->history_paragraphs);
        $this->assertSame('-7.3812345', $profile->map_latitude);
        $this->assertSame('112.7654321', $profile->map_longitude);
        $this->assertFalse($profile->is_verified);
        $this->assertNull($profile->verified_by);
        $this->assertNull($profile->verified_at);
        $this->assertSame($admin->id, $profile->updated_by);

        // Verifikasi & batalkan verifikasi melalui endpoint terkontrol
        $this->actingAs($admin)->patch(route('admin.portal-settings.verify'))->assertRedirect();
        $verified = $profile->fresh();
        $this->assertNotNull($verified);
        $this->assertTrue($verified->is_verified);
        $this->assertSame($admin->id, $verified->verified_by);
        $this->assertNotNull($verified->verified_at);

        $this->actingAs($admin)->patch(route('admin.portal-settings.unverify'))->assertRedirect();
        $unverified = $profile->fresh();
        $this->assertNotNull($unverified);
        $this->assertFalse($unverified->is_verified);
        $this->assertNull($unverified->verified_by);
        $this->assertNull($unverified->verified_at);
    }

    public function test_validation_rejects_invalid_fields_and_disallowed_svg_uploads(): void
    {
        $admin = User::factory()->admin()->create();
        $this->seed(VillageProfileSeeder::class);

        $svgFile = UploadedFile::fake()->createWithContent(
            'bahaya.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>',
        );

        $this->actingAs($admin)
            ->put(route('admin.portal-settings.update'), [
                'portal_name' => '',
                'portal_tagline' => 'Tagline',
                'hero_subtitle' => 'Sub',
                'hero_title' => 'Judul',
                'hero_description' => 'Desc',
                'village_name' => 'Desa Pepe',
                'postal_code' => 'ABC12',
                'official_phone' => 'bukan<script>nomor',
                'official_email' => 'email-tidak-valid',
                'official_instagram' => 'instagram-tanpa-url',
                'map_latitude' => '120.5',
                'map_longitude' => '',
                'logo' => $svgFile,
                'missions' => [
                    ['code' => '', 'title' => '', 'description' => 'Isi'],
                ],
            ])
            ->assertSessionHasErrors([
                'portal_name',
                'postal_code',
                'official_phone',
                'official_email',
                'official_instagram',
                'map_latitude',
                'map_longitude',
                'logo',
                'missions.0.code',
                'missions.0.title',
            ]);

        $this->actingAs($admin)
            ->post(route('admin.portal-settings.officials.store'), [
                'role_title' => '',
                'category' => 'kategori_tidak_valid',
                'photo' => $svgFile,
                'sort_order' => -5,
            ])
            ->assertSessionHasErrors([
                'role_title',
                'category',
                'photo',
                'sort_order',
            ]);

        $this->actingAs($admin)
            ->post(route('admin.portal-settings.potentials.store'), [
                'title' => '',
                'tag' => '',
                'description' => '',
                'link_url' => 'javascript:alert(1)',
                'image' => $svgFile,
            ])
            ->assertSessionHasErrors([
                'title',
                'tag',
                'description',
                'link_url',
                'image',
            ]);
    }

    public function test_officials_and_potentials_crud_ignore_spoofed_parent_and_preserve_media_on_soft_delete(): void
    {
        Storage::fake(PublicImageStorage::DISK);
        $admin = User::factory()->admin()->create();
        $spoofUser = User::factory()->warga()->create();
        $this->seed(VillageProfileSeeder::class);

        $singletonProfile = VillageProfile::query()->firstOrFail();

        // Create official dengan foto + spoofing village_profile_id & audit fields
        $officialPhoto = UploadedFile::fake()->image('kades.jpg', 200, 200);
        $this->actingAs($admin)
            ->post(route('admin.portal-settings.officials.store'), [
                'village_profile_id' => 99999,
                'name' => 'Perangkat Uji',
                'role_title' => 'Staf Pelayanan Uji',
                'category' => VillageOfficial::CATEGORY_STAFF,
                'scope' => 'Pelayanan surat warga.',
                'photo' => $officialPhoto,
                'sort_order' => 8,
                'is_active' => true,
                'is_verified' => true,
                'verified_by' => $spoofUser->id,
                'created_by' => $spoofUser->id,
                'updated_by' => $spoofUser->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.portal-settings.edit'));

        $official = VillageOfficial::query()->where('role_title', 'Staf Pelayanan Uji')->firstOrFail();
        $this->assertSame($singletonProfile->id, $official->village_profile_id);
        $this->assertFalse($official->is_verified);
        $this->assertSame($admin->id, $official->created_by);
        $this->assertNotNull($official->photo_path);
        $firstPhotoPath = $official->photo_path;
        Storage::disk(PublicImageStorage::DISK)->assertExists($firstPhotoPath);

        // Update official mengganti foto -> foto lama terhapus, foto baru tersimpan
        $replacementPhoto = UploadedFile::fake()->image('kades-baru.png', 200, 200);
        $this->actingAs($admin)
            ->post(route('admin.portal-settings.officials.update', $official), [
                '_method' => 'put',
                'name' => 'Perangkat Uji Diperbarui',
                'role_title' => 'Staf Pelayanan Uji',
                'category' => VillageOfficial::CATEGORY_SECRETARIAT,
                'photo' => $replacementPhoto,
                'sort_order' => 9,
                'is_active' => true,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.portal-settings.edit'));

        $updatedOfficial = $official->fresh();
        $this->assertNotNull($updatedOfficial);
        $this->assertNotNull($updatedOfficial->photo_path);
        $this->assertNotSame($firstPhotoPath, $updatedOfficial->photo_path);
        Storage::disk(PublicImageStorage::DISK)->assertMissing($firstPhotoPath);
        Storage::disk(PublicImageStorage::DISK)->assertExists($updatedOfficial->photo_path);

        // Soft delete official -> foto TETAP dipertahankan di storage
        $retainedPhotoPath = $updatedOfficial->photo_path;
        $this->actingAs($admin)->delete(route('admin.portal-settings.officials.destroy', $updatedOfficial))->assertRedirect();
        $this->assertSoftDeleted('village_officials', ['id' => $updatedOfficial->id]);
        Storage::disk(PublicImageStorage::DISK)->assertExists($retainedPhotoPath);

        // Restore official -> nonaktif & belum terverifikasi, foto tetap ada
        $this->actingAs($admin)->post(route('admin.portal-settings.officials.restore', $updatedOfficial))->assertRedirect();
        $this->assertNotSoftDeleted('village_officials', ['id' => $updatedOfficial->id]);
        $this->assertFalse((bool) $updatedOfficial->fresh()?->is_active);
        $this->assertFalse((bool) $updatedOfficial->fresh()?->is_verified);
        Storage::disk(PublicImageStorage::DISK)->assertExists($retainedPhotoPath);

        // Aktifkan kembali lalu verifikasi official (verifikasi mewajibkan data aktif & bernilai nama valid)
        $this->actingAs($admin)->patch(route('admin.portal-settings.officials.toggle-active', $updatedOfficial))->assertRedirect();
        $this->assertTrue((bool) $updatedOfficial->fresh()?->is_active);
        $this->actingAs($admin)->patch(route('admin.portal-settings.officials.verify', $updatedOfficial))->assertRedirect();
        $this->assertTrue((bool) $updatedOfficial->fresh()?->is_verified);

        // Hapus foto saat edit -> photo_path menjadi null dan file dihapus
        $this->actingAs($admin)
            ->put(route('admin.portal-settings.officials.update', $updatedOfficial), [
                'role_title' => 'Staf Pelayanan Uji',
                'category' => VillageOfficial::CATEGORY_SECRETARIAT,
                'remove_photo' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($updatedOfficial->fresh()?->photo_path);
        Storage::disk(PublicImageStorage::DISK)->assertMissing($retainedPhotoPath);

        // Create, update, verify, soft-delete, restore Potential dengan gambar
        $potentialImage = UploadedFile::fake()->image('potensi.jpg', 200, 200);
        $this->actingAs($admin)
            ->post(route('admin.portal-settings.potentials.store'), [
                'village_profile_id' => 99999,
                'title' => 'Wisata Agro Desa',
                'tag' => 'Wisata Desa',
                'description' => 'Potensi wisata edukasi pertanian warga.',
                'link_url' => '/kegiatan',
                'link_label' => 'Lihat Kegiatan',
                'image' => $potentialImage,
                'sort_order' => 4,
                'is_verified' => true,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.portal-settings.edit'));

        $potential = VillagePotential::query()->where('title', 'Wisata Agro Desa')->firstOrFail();
        $this->assertSame($singletonProfile->id, $potential->village_profile_id);
        $this->assertFalse($potential->is_verified);
        $this->assertNotNull($potential->image_path);
        $potentialImagePath = $potential->image_path;
        Storage::disk(PublicImageStorage::DISK)->assertExists($potentialImagePath);

        $this->actingAs($admin)->delete(route('admin.portal-settings.potentials.destroy', $potential))->assertRedirect();
        $this->assertSoftDeleted('village_potentials', ['id' => $potential->id]);
        Storage::disk(PublicImageStorage::DISK)->assertExists($potentialImagePath);

        $this->actingAs($admin)->post(route('admin.portal-settings.potentials.restore', $potential))->assertRedirect();
        $this->assertNotSoftDeleted('village_potentials', ['id' => $potential->id]);
    }

    public function test_profile_image_replacement_rollback_preserves_old_file_and_shared_references_are_protected(): void
    {
        Storage::fake(PublicImageStorage::DISK);
        $admin = User::factory()->admin()->create();
        $this->seed(VillageProfileSeeder::class);

        $profile = VillageProfile::query()->firstOrFail();
        $initialHero = UploadedFile::fake()->image('hero-awal.jpg', 300, 200);

        $this->actingAs($admin)
            ->post(route('admin.portal-settings.update'), [
                '_method' => 'put',
                'portal_name' => $profile->portal_name,
                'portal_tagline' => $profile->portal_tagline,
                'hero_subtitle' => $profile->hero_subtitle,
                'hero_title' => $profile->hero_title,
                'hero_description' => $profile->hero_description,
                'village_name' => $profile->village_name,
                'hero_image' => $initialHero,
            ])
            ->assertSessionHasNoErrors();

        $profile->refresh();
        $oldHeroPath = $profile->hero_image_path;
        $this->assertNotNull($oldHeroPath);
        Storage::disk(PublicImageStorage::DISK)->assertExists($oldHeroPath);

        // Simulasikan kegagalan transaksi database saat update dengan gambar baru
        $newHeroAttempt = UploadedFile::fake()->image('hero-gagal.png', 300, 200);

        VillageProfile::saving(static function (): never {
            throw new RuntimeException('Simulasi kegagalan simpan profil.');
        });

        try {
            $response = $this->actingAs($admin)
                ->post(route('admin.portal-settings.update'), [
                    '_method' => 'put',
                    'portal_name' => 'Nama Gagal',
                    'portal_tagline' => $profile->portal_tagline,
                    'hero_subtitle' => $profile->hero_subtitle,
                    'hero_title' => $profile->hero_title,
                    'hero_description' => $profile->hero_description,
                    'village_name' => $profile->village_name,
                    'hero_image' => $newHeroAttempt,
                ]);
            $response->assertStatus(500);
        } finally {
            VillageProfile::flushEventListeners();
        }

        // File lama tetap ada, file baru gagal harus sudah dibersihkan
        $this->assertSame($oldHeroPath, $profile->fresh()?->hero_image_path);
        Storage::disk(PublicImageStorage::DISK)->assertExists($oldHeroPath);
        $this->assertCount(1, Storage::disk(PublicImageStorage::DISK)->allFiles('portal/profil'));

        // Uji proteksi file yang direferensikan oleh record/kolom lain
        $potentialUsingSameFile = VillagePotential::query()->firstOrFail();
        $potentialUsingSameFile->forceFill(['image_path' => $oldHeroPath])->save();

        // Hapus hero_image dari profile -> file TIDAK boleh dihapus karena masih dipakai oleh potential
        $this->actingAs($admin)
            ->put(route('admin.portal-settings.update'), [
                'portal_name' => $profile->portal_name,
                'portal_tagline' => $profile->portal_tagline,
                'hero_subtitle' => $profile->hero_subtitle,
                'hero_title' => $profile->hero_title,
                'hero_description' => $profile->hero_description,
                'village_name' => $profile->village_name,
                'remove_hero_image' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertNull($profile->fresh()?->hero_image_path);
        Storage::disk(PublicImageStorage::DISK)->assertExists($oldHeroPath);
    }
}
