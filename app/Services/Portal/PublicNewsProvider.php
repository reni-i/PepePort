<?php

namespace App\Services\Portal;

use App\Models\News;
use App\Services\Media\PublicImageStorage;
use Carbon\CarbonInterface;

class PublicNewsProvider
{
    public function __construct(public PublicImageStorage $imageStorage) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function getHomePreviewProps(int $limit = 3): array
    {
        return array_values(News::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (News $article): array => $this->serializeArticle($article))
            ->all());
    }

    /**
     * @return array{articles: list<array<string, mixed>>, categories: list<string>}
     */
    public function getIndexProps(): array
    {
        $articles = array_values(News::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (News $article): array => $this->serializeArticle($article))
            ->all());

        return [
            'articles' => $articles,
            'categories' => ['Semua', ...News::CATEGORIES],
        ];
    }

    /**
     * @return array{article: array<string, mixed>, relatedArticles: list<array<string, mixed>>}|null
     */
    public function getDetailProps(string $slug): ?array
    {
        $article = News::query()
            ->published()
            ->where('slug', $slug)
            ->first();

        if ($article === null) {
            return null;
        }

        $related = array_values(News::query()
            ->published()
            ->where('id', '!=', $article->id)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->map(fn (News $item): array => $this->serializeArticle($item))
            ->all());

        return [
            'article' => $this->serializeArticle($article),
            'relatedArticles' => $related,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeArticle(News $article): array
    {
        $publishedDate = $article->published_at ?? $article->created_at;

        return [
            'id' => $article->id,
            'slug' => $article->slug,
            'title' => $article->title,
            'category' => $article->category,
            'publishedAt' => $this->formatIndonesianDate($publishedDate),
            'readTime' => $article->read_time ?: News::estimateReadTime($article->content),
            'author' => $article->author ?: 'Admin Desa Pepe',
            'sourceName' => $article->source_name ?: 'Pemerintah Desa Pepe',
            'sourceUrl' => $article->source_url ?: '',
            'excerpt' => $article->excerpt,
            'contentHtml' => $article->content,
            'image' => $this->imageStorage->url($article->image_path),
            'imageAttribution' => $article->image_attribution,
            'imageSourceUrl' => $article->image_source_url,
            'featured' => (bool) $article->is_featured,
        ];
    }

    private function formatIndonesianDate(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '-';
        }

        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $monthName = $months[$date->month] ?? $date->format('F');

        return "{$date->day} {$monthName} {$date->year}";
    }
}
