<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VillageOfficial>
 */
class VillageOfficialFactory extends Factory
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
            'name' => null,
            'role_title' => 'Perangkat Desa (Contoh Slot)',
            'category' => VillageOfficial::CATEGORY_STAFF,
            'scope' => null,
            'photo_path' => null,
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
     * Tandai slot perangkat desa sebagai terverifikasi resmi.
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
     * Tandai perangkat desa sebagai nonaktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
