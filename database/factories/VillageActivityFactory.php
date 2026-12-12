<?php

namespace Database\Factories;

use App\Models\VillageActivity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VillageActivity>
 */
class VillageActivityFactory extends Factory
{
    protected $model = VillageActivity::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(5);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 9999),
            'category' => fake()->randomElement(VillageActivity::CATEGORIES),
            'summary' => fake()->paragraph(2),
            'description' => '<p>'.e(fake()->paragraph(3)).'</p><p>'.e(fake()->paragraph(2)).'</p>',
            'activity_date' => now()->subDays(3)->format('Y-m-d'),
            'date_label' => null,
            'start_time' => '09:00',
            'end_time' => '11:30',
            'time_label' => null,
            'location' => 'Balai Desa Pepe, Kecamatan Sedati',
            'organizer' => 'Pemerintah Desa Pepe',
            'source_name' => 'Website Resmi Desa Pepe',
            'source_url' => null,
            'image_path' => null,
            'image_attribution' => null,
            'image_source_url' => null,
            'publication_status' => VillageActivity::PUBLICATION_DRAFT,
            'is_featured' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'publication_status' => VillageActivity::PUBLICATION_PUBLISHED,
        ]);
    }

    public function upcoming(int $daysAhead = 5): static
    {
        return $this->state(fn (): array => [
            'activity_date' => now()->addDays($daysAhead)->format('Y-m-d'),
        ]);
    }
}
