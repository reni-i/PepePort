<?php

namespace Database\Factories;

use App\Enums\PotentialActivityStatus;
use App\Enums\PotentialSourceType;
use App\Models\User;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VillagePotential>
 */
class VillagePotentialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'village_profile_id' => VillageProfile::factory(),
            'title' => 'Potensi Wilayah Contoh',
            'tag' => 'Potensi Lokal',
            'description' => 'Deskripsi potensi wilayah contoh yang menunggu pemutakhiran data resmi.',
            'image_path' => null,
            'link_url' => null,
            'link_label' => null,
            'data_year' => null,
            'publication_year' => null,
            'source_name' => null,
            'source_type' => null,
            'source_url' => null,
            'activity_status' => PotentialActivityStatus::PendingConfirmation,
            'confirmation_note' => null,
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
     * Tandai potensi desa sebagai terverifikasi resmi.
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
     * Tandai potensi desa sebagai nonaktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Tandai potensi sebagai referensi historis dengan perbedaan tahun data dan tahun publikasi.
     */
    public function historical(int $dataYear = 2021, int $publicationYear = 2023): static
    {
        return $this->state(fn (array $attributes): array => [
            'data_year' => $dataYear,
            'publication_year' => $publicationYear,
            'source_name' => 'Publikasi Riset Contoh',
            'source_type' => PotentialSourceType::CommunityServicePublication,
            'activity_status' => PotentialActivityStatus::Historical,
        ]);
    }
}
