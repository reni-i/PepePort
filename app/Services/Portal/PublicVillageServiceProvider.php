<?php

namespace App\Services\Portal;

use App\Models\VillageService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Menyediakan data publik katalog dan detail Layanan Desa
 * yang berstatus aktif dan terverifikasi resmi dengan caching aman.
 *
 * @phpstan-type StructuredRequirementItem array{
 *     label: string,
 *     requirement_type: string,
 *     condition_note: string|null,
 * }
 * @phpstan-type PublicSubServiceRecord array{
 *     id: int,
 *     title: string,
 *     slug: string,
 *     summary: string|null,
 *     action_note: string|null,
 *     requirements: list<StructuredRequirementItem>,
 *     procedures: list<string>,
 *     special_notes: list<string>,
 * }
 * @phpstan-type PublicServiceRecord array{
 *     id: int,
 *     slug: string,
 *     title: string,
 *     category: string,
 *     service_channel: string,
 *     external_url: string|null,
 *     short_description: string,
 *     paragraphs: list<string>,
 *     requirements: list<string>,
 *     requirement_items: list<StructuredRequirementItem>,
 *     procedures: list<string>,
 *     estimated_duration: string|null,
 *     fee_information: string|null,
 *     additional_info: string|null,
 *     special_notes: list<string>,
 *     sub_services: list<PublicSubServiceRecord>,
 *     is_featured: bool,
 *     sort_order: int,
 * }
 * @phpstan-type PublicServiceSummary array{
 *     id: int,
 *     code: string,
 *     slug: string,
 *     title: string,
 *     category: string,
 *     service_channel: string,
 *     external_url: string|null,
 *     short_description: string,
 *     requirements_count: int,
 *     sub_services_count: int,
 *     estimated_duration: string|null,
 *     is_featured: bool,
 *     sort_order: int,
 * }
 * @phpstan-type PublicRelatedService array{
 *     id: int,
 *     slug: string,
 *     title: string,
 *     category: string,
 *     service_channel: string,
 *     short_description: string,
 * }
 */
class PublicVillageServiceProvider
{
    public const CACHE_KEY = 'portal.public_village_services';

    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Ambil data katalog layanan publik untuk halaman `/layanan`.
     *
     * @return array{
     *     services: list<PublicServiceSummary>,
     *     categories: list<string>,
     *     plavonUrl: string,
     * }
     */
    public function getIndexProps(): array
    {
        $published = $this->getPublishedServices();
        $summaries = [];

        foreach ($published as $index => $item) {
            $requirementItemsCount = count($item['requirement_items']);

            $summaries[] = [
                'id' => $item['id'],
                'code' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'slug' => $item['slug'],
                'title' => $item['title'],
                'category' => $item['category'],
                'service_channel' => $item['service_channel'],
                'external_url' => $item['external_url'],
                'short_description' => $item['short_description'],
                'requirements_count' => $requirementItemsCount > 0 ? $requirementItemsCount : count($item['requirements']),
                'sub_services_count' => count($item['sub_services']),
                'estimated_duration' => $item['estimated_duration'],
                'is_featured' => $item['is_featured'],
                'sort_order' => $item['sort_order'],
            ];
        }

        return [
            'services' => $summaries,
            'categories' => VillageService::CATEGORIES,
            'plavonUrl' => VillageService::PLAVON_URL,
        ];
    }

    /**
     * Ambil data detail layanan publik dan rekomendasi terkait untuk `/layanan/{slug}`.
     * Mengembalikan null apabila slug tidak ditemukan atau layanan tidak memenuhi syarat publik.
     *
     * @return array{
     *     service: PublicServiceRecord,
     *     relatedServices: list<PublicRelatedService>,
     * }|null
     */
    public function getServiceDetailProps(string $slug): ?array
    {
        $normalizedSlug = trim(strtolower($slug));

        if ($normalizedSlug === '') {
            return null;
        }

        $published = $this->getPublishedServices();
        $target = null;

        foreach ($published as $item) {
            if ($item['slug'] === $normalizedSlug) {
                $target = $item;
                break;
            }
        }

        if ($target === null) {
            return null;
        }

        $sameChannel = [];
        $otherServices = [];

        foreach ($published as $item) {
            if ($item['slug'] === $target['slug']) {
                continue;
            }

            $summary = [
                'id' => $item['id'],
                'slug' => $item['slug'],
                'title' => $item['title'],
                'category' => $item['category'],
                'service_channel' => $item['service_channel'],
                'short_description' => $item['short_description'],
            ];

            if ($item['category'] === $target['category'] || $item['service_channel'] === $target['service_channel']) {
                $sameChannel[] = $summary;
            } else {
                $otherServices[] = $summary;
            }
        }

        /** @var list<PublicRelatedService> $relatedServices */
        $relatedServices = array_slice([...$sameChannel, ...$otherServices], 0, 3);

        return [
            'service' => $target,
            'relatedServices' => $relatedServices,
        ];
    }

    /**
     * Hapus cache katalog layanan publik agar perubahan admin segera terlihat.
     */
    public function clearCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable $exception) {
            Log::warning('Failed to clear public village services cache.', [
                'exception' => $exception::class,
            ]);
        }
    }

    /**
     * @return list<PublicServiceRecord>
     */
    protected function getPublishedServices(): array
    {
        try {
            return Cache::remember(
                self::CACHE_KEY,
                now()->addSeconds(self::CACHE_TTL_SECONDS),
                fn (): array => $this->loadFromDatabase(),
            );
        } catch (Throwable $exception) {
            Log::warning('Failed to resolve public village services via cache; trying database directly.', [
                'exception' => $exception::class,
            ]);
        }

        try {
            return $this->loadFromDatabase();
        } catch (Throwable $exception) {
            Log::warning('Failed to load public village services from database; returning empty list.', [
                'exception' => $exception::class,
            ]);

            return [];
        }
    }

    /**
     * @return list<PublicServiceRecord>
     */
    protected function loadFromDatabase(): array
    {
        $records = VillageService::query()
            ->with([
                'subServices' => static function ($query): void {
                    $query->select([
                        'id',
                        'village_service_id',
                        'title',
                        'slug',
                        'summary',
                        'action_note',
                        'requirements',
                        'procedures',
                        'special_notes',
                        'sort_order',
                        'is_active',
                    ])
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
            ])
            ->select([
                'id',
                'slug',
                'title',
                'category',
                'service_channel',
                'short_description',
                'description',
                'requirements',
                'requirement_items',
                'procedures',
                'estimated_duration',
                'fee_information',
                'additional_info',
                'special_notes',
                'external_url',
                'is_featured',
                'sort_order',
            ])
            ->where('is_active', true)
            ->where('is_verified', true)
            ->orderBy('sort_order')
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        $published = [];

        foreach ($records as $record) {
            $channel = in_array($record->service_channel, VillageService::CHANNELS, true)
                ? (string) $record->service_channel
                : VillageService::CHANNEL_KANTOR_DESA;

            $flatRequirements = $this->normalizeStringList($record->requirements);
            $structuredItems = $this->normalizeRequirementItems($record->requirement_items, $flatRequirements);

            $subServices = [];
            foreach ($record->subServices as $sub) {
                $subServices[] = [
                    'id' => (int) $sub->id,
                    'title' => (string) $sub->title,
                    'slug' => (string) $sub->slug,
                    'summary' => $this->cleanNullableString($sub->summary),
                    'action_note' => $this->cleanNullableString($sub->action_note),
                    'requirements' => $this->normalizeRequirementItems($sub->requirements, []),
                    'procedures' => $this->normalizeStringList($sub->procedures),
                    'special_notes' => $this->normalizeStringList($sub->special_notes),
                ];
            }

            $externalUrl = $this->cleanNullableString($record->external_url);
            if ($channel === VillageService::CHANNEL_PLAVON && $externalUrl === null) {
                $externalUrl = VillageService::PLAVON_URL;
            }

            $published[] = [
                'id' => (int) $record->id,
                'slug' => (string) $record->slug,
                'title' => (string) $record->title,
                'category' => (string) $record->category,
                'service_channel' => $channel,
                'external_url' => $externalUrl,
                'short_description' => (string) $record->short_description,
                'paragraphs' => $this->splitParagraphs($record->description),
                'requirements' => $flatRequirements,
                'requirement_items' => $structuredItems,
                'procedures' => $this->normalizeStringList($record->procedures),
                'estimated_duration' => $this->cleanNullableString($record->estimated_duration),
                'fee_information' => $this->cleanNullableString($record->fee_information),
                'additional_info' => $this->cleanNullableString($record->additional_info),
                'special_notes' => $this->normalizeStringList($record->special_notes),
                'sub_services' => $subServices,
                'is_featured' => (bool) $record->is_featured,
                'sort_order' => (int) $record->sort_order,
            ];
        }

        return $published;
    }

    /**
     * @return list<string>
     */
    private function splitParagraphs(string $description): array
    {
        $trimmed = trim($description);

        if ($trimmed === '') {
            return [];
        }

        $chunks = preg_split('/\r?\n\s*\r?\n/u', $trimmed);

        if ($chunks === false) {
            return [$trimmed];
        }

        $paragraphs = [];

        foreach ($chunks as $chunk) {
            $cleaned = trim($chunk);

            if ($cleaned !== '') {
                $paragraphs[] = $cleaned;
            }
        }

        return $paragraphs !== [] ? $paragraphs : [$trimmed];
    }

    /**
     * @return list<string>
     */
    private function normalizeStringList(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $items = [];

        foreach ($raw as $item) {
            if (! is_string($item)) {
                continue;
            }

            $cleaned = trim($item);

            if ($cleaned !== '') {
                $items[] = $cleaned;
            }
        }

        return $items;
    }

    /**
     * @param  list<string>  $fallbackStrings
     * @return list<StructuredRequirementItem>
     */
    private function normalizeRequirementItems(mixed $raw, array $fallbackStrings): array
    {
        if (! is_array($raw) || $raw === []) {
            $items = [];

            foreach ($fallbackStrings as $text) {
                $items[] = [
                    'label' => $text,
                    'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                    'condition_note' => null,
                ];
            }

            return $items;
        }

        $items = [];

        foreach ($raw as $entry) {
            if (is_string($entry)) {
                $cleaned = trim($entry);

                if ($cleaned !== '') {
                    $items[] = [
                        'label' => $cleaned,
                        'requirement_type' => VillageService::REQUIREMENT_TYPE_MANDATORY,
                        'condition_note' => null,
                    ];
                }

                continue;
            }

            if (! is_array($entry)) {
                continue;
            }

            $label = is_string($entry['label'] ?? null) ? trim($entry['label']) : '';

            if ($label === '') {
                continue;
            }

            $rawType = is_string($entry['requirement_type'] ?? null) ? strtolower(trim($entry['requirement_type'])) : '';
            $type = in_array($rawType, VillageService::REQUIREMENT_TYPES, true)
                ? $rawType
                : VillageService::REQUIREMENT_TYPE_MANDATORY;
            $conditionNote = is_string($entry['condition_note'] ?? null) ? trim($entry['condition_note']) : '';

            $items[] = [
                'label' => $label,
                'requirement_type' => $type,
                'condition_note' => $conditionNote !== '' ? $conditionNote : null,
            ];
        }

        return $items;
    }

    private function cleanNullableString(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
