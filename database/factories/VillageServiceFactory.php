<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VillageService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VillageService>
 */
class VillageServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = $this->faker->unique()->numberBetween(1, 99999);
        $title = "Layanan Contoh Administrasi {$number}";

        return [
            'title' => $title,
            'slug' => Str::slug($title),
            'category' => $this->faker->randomElement(VillageService::CATEGORIES),
            'service_channel' => VillageService::CHANNEL_KANTOR_DESA,
            'short_description' => 'Panduan contoh pengurusan layanan administrasi untuk keperluan uji sistem.',
            'description' => "Narasi gambaran umum contoh layanan administrasi {$number}.\n\nInformasi ini hanya digunakan sebagai data uji dan bukan ketentuan resmi Pemerintah Desa.",
            'requirements' => [
                'Contoh berkas: Identitas pemohon (KTP/KK contoh).',
                'Contoh berkas: Surat pengantar lingkungan setempat.',
            ],
            'requirement_items' => null,
            'procedures' => [
                'Contoh langkah 1: Siapkan seluruh berkas pendukung.',
                'Contoh langkah 2: Serahkan berkas ke loket pelayanan untuk pemeriksaan.',
                'Contoh langkah 3: Terima dokumen setelah proses verifikasi selesai.',
            ],
            'estimated_duration' => null,
            'fee_information' => null,
            'additional_info' => null,
            'special_notes' => null,
            'external_url' => null,
            'is_featured' => false,
            'sort_order' => 1,
            'is_active' => true,
            'is_verified' => false,
            'verified_by' => null,
            'verified_at' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    /**
     * Tandai layanan sebagai terverifikasi resmi.
     */
    public function verified(?User $verifier = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_verified' => true,
            'verified_by' => $verifier?->id,
            'verified_at' => now(),
        ]);
    }

    /**
     * Tandai layanan sebagai nonaktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Tandai layanan sebagai sorotan utama katalog.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_featured' => true,
        ]);
    }

    /**
     * Tandai layanan sebagai layanan Adminduk melalui PLAVON Sidoarjo.
     */
    public function plavon(): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => VillageService::CATEGORY_POPULATION,
            'service_channel' => VillageService::CHANNEL_PLAVON,
            'external_url' => VillageService::PLAVON_URL,
        ]);
    }
}
