<?php

namespace Database\Seeders;

use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use Illuminate\Database\Seeder;

class VillageProfileSeeder extends Seeder
{
    /**
     * Seed profil portal awal, tujuh slot jabatan pemerintahan, dan data contoh potensi/fasilitas
     * secara idempoten tanpa menimpa perubahan yang sudah dilakukan admin.
     */
    public function run(): void
    {
        $profile = VillageProfile::query()->first();

        if ($profile === null || (! $profile->is_verified && $profile->updated_by === null)) {
            $profile ??= new VillageProfile;
            $profile->forceFill([
                'portal_name' => 'PepePort',
                'portal_tagline' => 'Smart Digital Village Portal',
                'logo_path' => null,
                'hero_subtitle' => 'Desa Pepe — Kec. Sedati, Kab. Sidoarjo',
                'hero_title' => 'Portal Informasi Digital Pemerintah Desa Pepe.',
                'hero_description' => 'Akses informasi resmi profil desa, panduan layanan administrasi desa & kependudukan, berita, agenda, dan direktori UMKM Desa Pepe.',
                'hero_image_path' => null,
                'hero_image_caption' => 'Foto latar belakang merupakan ilustrasi lanskap pedesaan (placeholder).',
                'village_name' => 'Desa Pepe',
                'district_name' => 'Sedati',
                'regency_name' => 'Kabupaten Sidoarjo',
                'province_name' => 'Jawa Timur',
                'region_code' => '3515172002',
                'postal_code' => '61253',
                'area_size' => null,
                'population_summary' => null,
                'territory_divisions' => null,
                'profile_hero_subtitle' => 'PROFIL RESMI DESA PEPE',
                'profile_hero_title' => 'Mengenal Lebih Dekat Desa Pepe',
                'profile_hero_description' => 'Informasi resmi identitas wilayah, tata kelola pemerintahan, dan lokasi Kantor Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo.',
                'history_title' => null,
                'history_paragraphs' => [],
                'history_image_path' => null,
                'vision_text' => null,
                'missions' => [],
                'public_facilities' => [],
                'office_address' => 'Jalan H. Soelaiman No. 1, Desa Pepe, Kecamatan Sedati, Kabupaten Sidoarjo',
                'service_hours' => null,
                'official_phone' => '085179704781',
                'official_email' => 'pepe@sidoarjokab.go.id',
                'official_instagram' => 'https://www.instagram.com/pemdes_pepe',
                'map_latitude' => '-7.4032283',
                'map_longitude' => '112.7683818',
                'is_verified' => true,
                'verified_by' => null,
                'verified_at' => now(),
            ])->save();
        } elseif ($profile->updated_by === null && str_contains((string) $profile->hero_description, 'transparansi publik')) {
            $profile->forceFill([
                'hero_description' => 'Akses informasi resmi profil desa, panduan layanan administrasi desa & kependudukan, berita, agenda, dan direktori UMKM Desa Pepe.',
            ])->save();
        }

        $officialSlots = [
            [
                'role_title' => 'Kepala Desa',
                'category' => VillageOfficial::CATEGORY_LEADERSHIP,
                'scope' => 'Memimpin penyelenggaraan pemerintahan, pembangunan, serta pembinaan kemasyarakatan Desa Pepe.',
                'sort_order' => 1,
            ],
            [
                'role_title' => 'Sekretaris Desa',
                'category' => VillageOfficial::CATEGORY_SECRETARIAT,
                'scope' => 'Mengkoordinasikan kesekretariatan, administrasi umum, perencanaan, dan tata naskah desa.',
                'sort_order' => 2,
            ],
            [
                'role_title' => 'Kaur Tata Usaha & Umum',
                'category' => VillageOfficial::CATEGORY_STAFF,
                'scope' => null,
                'sort_order' => 3,
            ],
            [
                'role_title' => 'Kaur Keuangan & Perencanaan',
                'category' => VillageOfficial::CATEGORY_STAFF,
                'scope' => null,
                'sort_order' => 4,
            ],
            [
                'role_title' => 'Kasi Pemerintahan',
                'category' => VillageOfficial::CATEGORY_STAFF,
                'scope' => null,
                'sort_order' => 5,
            ],
            [
                'role_title' => 'Kasi Kesejahteraan & Pelayanan',
                'category' => VillageOfficial::CATEGORY_STAFF,
                'scope' => null,
                'sort_order' => 6,
            ],
            [
                'role_title' => 'Kepala Dusun / Kewilayahan',
                'category' => VillageOfficial::CATEGORY_STAFF,
                'scope' => null,
                'sort_order' => 7,
            ],
        ];

        foreach ($officialSlots as $slot) {
            $exists = VillageOfficial::withTrashed()
                ->where('village_profile_id', $profile->id)
                ->where('role_title', $slot['role_title'])
                ->exists();

            if ($exists) {
                continue;
            }

            $official = new VillageOfficial;
            $official->forceFill([
                'village_profile_id' => $profile->id,
                'name' => null,
                'role_title' => $slot['role_title'],
                'category' => $slot['category'],
                'scope' => $slot['scope'],
                'photo_path' => null,
                'sort_order' => $slot['sort_order'],
                'is_active' => true,
                'is_verified' => false,
                'verified_by' => null,
                'verified_at' => null,
            ])->save();
        }

        $potentialSamples = [
            [
                'title' => 'Ekonomi Warga & UMKM',
                'tag' => 'Potensi Ekonomi',
                'description' => 'Ruang promosi produk kuliner, kerajinan tangan, dan usaha mikro masyarakat yang terhubung ke direktori UMKM PepePort.',
                'link_url' => '/#umkm',
                'link_label' => 'Lihat Direktori UMKM',
                'sort_order' => 1,
            ],
            [
                'title' => 'Pertanian & Pangan Lokal',
                'tag' => 'Sumber Daya Alam',
                'description' => 'Gambaran umum sektor pertanian dan hasil bumi warga. Rincian komoditas unggulan menunggu input data resmi Desa Pepe.',
                'link_url' => null,
                'link_label' => null,
                'sort_order' => 2,
            ],
            [
                'title' => 'Komunitas & Gotong Royong',
                'tag' => 'Sosial Kemasyarakatan',
                'description' => 'Semangat kebersamaan warga dalam kerja bakti, kegiatan sosial, dan agenda pemberdayaan masyarakat Desa Pepe.',
                'link_url' => '/#berita',
                'link_label' => 'Lihat Agenda Warga',
                'sort_order' => 3,
            ],
        ];

        foreach ($potentialSamples as $sample) {
            $exists = VillagePotential::withTrashed()
                ->where('village_profile_id', $profile->id)
                ->where('title', $sample['title'])
                ->exists();

            if ($exists) {
                continue;
            }

            $potential = new VillagePotential;
            $potential->forceFill([
                'village_profile_id' => $profile->id,
                'title' => $sample['title'],
                'tag' => $sample['tag'],
                'description' => $sample['description'],
                'image_path' => null,
                'link_url' => $sample['link_url'],
                'link_label' => $sample['link_label'],
                'sort_order' => $sample['sort_order'],
                'is_active' => true,
                'is_verified' => false,
                'verified_by' => null,
                'verified_at' => null,
            ])->save();
        }
    }
}
