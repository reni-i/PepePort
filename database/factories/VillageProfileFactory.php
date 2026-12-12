<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VillageProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VillageProfile>
 */
class VillageProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'portal_name' => 'PepePort',
            'portal_tagline' => 'Smart Digital Village Portal',
            'logo_path' => null,
            'hero_subtitle' => 'Desa Pepe — Smart Digital Village Portal',
            'hero_title' => 'Satu Portal, Beragam Kemudahan untuk Warga Desa Pepe.',
            'hero_description' => 'Akses informasi desa, layanan administrasi, dan produk UMKM dengan lebih mudah melalui satu platform digital.',
            'hero_image_path' => null,
            'hero_image_caption' => 'Foto latar belakang merupakan ilustrasi lanskap pedesaan (placeholder).',
            'village_name' => 'Desa Pepe',
            'district_name' => null,
            'regency_name' => null,
            'province_name' => null,
            'region_code' => null,
            'postal_code' => null,
            'area_size' => null,
            'population_summary' => null,
            'territory_divisions' => null,
            'profile_hero_subtitle' => 'PROFIL DESA PEPE',
            'profile_hero_title' => 'Mengenal Lebih Dekat Desa Pepe',
            'profile_hero_description' => 'Mengenal kehidupan masyarakat, nilai kebersamaan, tata kelola pemerintahan, serta potensi lokal Desa Pepe.',
            'history_title' => 'Jejak Pertumbuhan & Identitas Masyarakat Desa Pepe',
            'history_paragraphs' => [
                'Bagian ini disiapkan sebagai ruang narasi sejarah berdirinya Desa Pepe (placeholder).',
            ],
            'history_image_path' => null,
            'vision_text' => 'Mewujudkan tata kelola desa yang informatif, transparan, dan mudah diakses warga melalui layanan digital terpadu.',
            'missions' => [
                [
                    'code' => '01',
                    'title' => 'Keterbukaan Layanan Publik',
                    'description' => 'Menyediakan panduan syarat dan alur administrasi yang jelas bagi warga.',
                ],
            ],
            'public_facilities' => [
                [
                    'name' => 'Balai & Kantor Pelayanan Desa',
                    'status' => 'Lokasi & rincian menunggu data resmi (Placeholder)',
                ],
            ],
            'office_address' => null,
            'service_hours' => null,
            'official_phone' => null,
            'official_email' => null,
            'map_latitude' => null,
            'map_longitude' => null,
            'is_verified' => false,
            'verified_by' => null,
            'verified_at' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    /**
     * Tandai profil desa sebagai terverifikasi resmi.
     */
    public function verified(?User $verifier = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_verified' => true,
            'verified_by' => $verifier?->id,
            'verified_at' => now(),
        ]);
    }
}
