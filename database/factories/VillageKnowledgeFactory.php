<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VillageKnowledge;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VillageKnowledge>
 */
class VillageKnowledgeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(4);

        return [
            'slug' => Str::slug($title),
            'title' => $title,
            'category' => fake()->randomElement([
                'Profil Desa',
                'Layanan Desa',
                'Kegiatan Desa',
                'Katalog UMKM',
                'Berita & Pengumuman',
            ]),
            'reference_url' => '/layanan',
            'keywords' => ['desa pepe', 'informasi portal'],
            'summary' => fake()->paragraph(),
            'content' => null,
            'is_verified' => false,
            'is_active' => true,
            'source_type' => 'manual',
            'source_id' => null,
            'verified_by' => null,
            'verified_at' => null,
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    /**
     * Tandai entri sebagai terverifikasi resmi.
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
     * Tandai entri sebagai nonaktif.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
