<?php

namespace Database\Factories;

use App\Enums\UmkmVerificationStatus;
use App\Models\Umkm;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Factory sintetis khusus untuk pengujian modul UMKM.
 *
 * @extends Factory<Umkm>
 */
class UmkmFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $suffix = fake()->unique()->numberBetween(1000, 9999);
        $name = 'Usaha Uji '.fake()->unique()->company();

        return [
            'name' => mb_substr($name, 0, 140),
            'slug' => Str::slug($name).'-'.$suffix,
            'category' => Umkm::CATEGORY_FOOD_BEVERAGE,
            'short_description' => 'Deskripsi singkat usaha sintetis untuk pengujian.',
            'description' => null,
            'address' => 'Jalan Uji Desa Pepe, Kecamatan Sedati',
            'google_maps_url' => null,
            'source_contact' => '081200000000',
            'public_contact' => null,
            'is_contact_public' => false,
            'discovery_source' => Umkm::DISCOVERY_GOOGLE_MAPS,
            'source_url' => null,
            'verification_status' => UmkmVerificationStatus::Candidate,
            'village_area_verified' => false,
            'confirmation_note' => null,
            'source_checked_at' => now(),
            'is_active' => false,
            'sort_order' => 0,
            'verified_by' => null,
            'verified_at' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function pendingConfirmation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'verification_status' => UmkmVerificationStatus::PendingConfirmation,
            'is_active' => false,
        ]);
    }

    public function verified(?User $verifier = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'verification_status' => UmkmVerificationStatus::Verified,
            'village_area_verified' => true,
            'is_active' => true,
            'verified_by' => $verifier?->id,
            'verified_at' => now(),
        ]);
    }

    public function inactiveOrInvalid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'verification_status' => UmkmVerificationStatus::InactiveOrInvalid,
            'is_active' => false,
        ]);
    }

    public function inVillageArea(bool $verifiedArea = true): static
    {
        return $this->state(fn (array $attributes): array => [
            'village_area_verified' => $verifiedArea,
        ]);
    }

    public function withPublicContact(string $contact = '081234567890'): static
    {
        return $this->state(fn (array $attributes): array => [
            'public_contact' => $contact,
            'is_contact_public' => true,
        ]);
    }
}
