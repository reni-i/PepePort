<?php

namespace App\Services\Portal;

use App\Models\VillageActivity;
use App\Services\Media\PublicImageStorage;
use Carbon\CarbonInterface;

class PublicActivityProvider
{
    public function __construct(public PublicImageStorage $imageStorage) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function getHomePreviewProps(int $limit = 3): array
    {
        $published = VillageActivity::query()
            ->published()
            ->orderByDesc('is_featured')
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VillageActivity $activity): array => $this->serializeActivity($activity));

        // Prioritaskan agenda akan datang jika ada, lalu isi sisanya dengan arsip terbaru.
        $upcoming = $published->where('status', VillageActivity::TIME_STATUS_UPCOMING)->values();
        $completed = $published->where('status', VillageActivity::TIME_STATUS_COMPLETED)->values();

        return array_values($upcoming
            ->concat($completed)
            ->take($limit)
            ->all());
    }

    /**
     * @return array{activities: list<array<string, mixed>>, categories: list<string>}
     */
    public function getIndexProps(): array
    {
        $activities = array_values(VillageActivity::query()
            ->published()
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VillageActivity $activity): array => $this->serializeActivity($activity))
            ->all());

        return [
            'activities' => $activities,
            'categories' => ['Semua', ...VillageActivity::CATEGORIES],
        ];
    }

    /**
     * @return array{activity: array<string, mixed>, relatedActivities: list<array<string, mixed>>}|null
     */
    public function getDetailProps(string $slug): ?array
    {
        $activity = VillageActivity::query()
            ->published()
            ->where('slug', $slug)
            ->first();

        if ($activity === null) {
            return null;
        }

        $related = array_values(VillageActivity::query()
            ->published()
            ->where('id', '!=', $activity->id)
            ->orderByDesc('activity_date')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->map(fn (VillageActivity $item): array => $this->serializeActivity($item))
            ->all());

        return [
            'activity' => $this->serializeActivity($activity),
            'relatedActivities' => $related,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeActivity(VillageActivity $activity): array
    {
        $date = $activity->activity_date;
        $isoDate = $date?->format('Y-m-d') ?? now()->format('Y-m-d');

        return [
            'id' => $activity->id,
            'slug' => $activity->slug,
            'title' => $activity->title,
            'category' => $activity->category,
            'status' => $activity->resolveTimeStatus(),
            'date' => $isoDate,
            'dayNumber' => $date ? $date->format('d') : '-',
            'monthShort' => $this->formatShortMonth($date),
            'yearNumber' => $date ? $date->year : (int) now()->year,
            'dateLabel' => $activity->date_label ?: $this->formatIndonesianDate($date),
            'time' => $activity->resolvedTimeLabel(),
            'location' => $activity->location,
            'organizer' => $activity->organizer ?: 'Pemerintah Desa Pepe',
            'sourceName' => $activity->source_name ?: 'Pemerintah Desa Pepe',
            'sourceUrl' => $activity->source_url ?: '',
            'summary' => $activity->summary,
            'descriptionHtml' => $activity->description,
            'image' => $this->imageStorage->url($activity->image_path),
            'imageAttribution' => $activity->image_attribution,
            'imageSourceUrl' => $activity->image_source_url,
            'featured' => (bool) $activity->is_featured,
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

    private function formatShortMonth(?CarbonInterface $date): string
    {
        if ($date === null) {
            return '-';
        }

        $months = [
            1 => 'JAN',
            2 => 'FEB',
            3 => 'MAR',
            4 => 'APR',
            5 => 'MEI',
            6 => 'JUN',
            7 => 'JUL',
            8 => 'AGU',
            9 => 'SEP',
            10 => 'OKT',
            11 => 'NOV',
            12 => 'DES',
        ];

        return $months[$date->month] ?? strtoupper($date->format('M'));
    }
}
