<?php

namespace Database\Factories;

use App\Models\News;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<News>
 */
class NewsFactory extends Factory
{
    protected $model = News::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(6);

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 9999),
            'category' => fake()->randomElement(News::CATEGORIES),
            'excerpt' => fake()->paragraph(2),
            'content' => '<p>'.e(fake()->paragraph(4)).'</p><p>'.e(fake()->paragraph(3)).'</p>',
            'image_path' => null,
            'image_attribution' => null,
            'image_source_url' => null,
            'author' => 'Admin Desa Pepe',
            'source_name' => 'Pemerintah Desa Pepe',
            'source_url' => null,
            'read_time' => '2 menit baca',
            'published_at' => now(),
            'status' => News::STATUS_DRAFT,
            'is_featured' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => News::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => News::STATUS_DRAFT,
        ]);
    }
}
