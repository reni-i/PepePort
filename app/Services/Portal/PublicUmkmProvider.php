<?php

namespace App\Services\Portal;

use App\Models\Umkm;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Menyediakan data publik katalog, detail, dan pratinjau beranda UMKM Desa Pepe
 * secara terpusat dari entri yang terverifikasi resmi, aktif, dan berada di wilayah Desa Pepe.
 *
 * @phpstan-type PublicUmkmPayload array{
 *     id: int,
 *     name: string,
 *     slug: string,
 *     category: string,
 *     short_description: string|null,
 *     description: string|null,
 *     address: string|null,
 *     google_maps_url: string|null,
 *     social_url: string|null,
 *     image_url: string|null,
 *     image_attribution: string|null,
 *     image_source_url: string|null,
 *     is_image_illustration: bool,
 *     is_featured: bool,
 *     public_contact: string|null,
 *     is_contact_public: bool,
 * }
 */
class PublicUmkmProvider
{
    public const CACHE_VERSION_KEY = 'portal.public_umkms.version';

    public const PER_PAGE = 9;

    public const HOME_PREVIEW_LIMIT = 4;

    private const CACHE_TTL_SECONDS = 3600;

    /**
     * Kolom minimum yang dibutuhkan untuk query katalog dan detail publik tanpa field internal.
     *
     * @var list<string>
     */
    private const PUBLIC_SELECT_COLUMNS = [
        'id',
        'name',
        'slug',
        'category',
        'short_description',
        'description',
        'address',
        'google_maps_url',
        'image_path',
        'image_attribution',
        'image_source_url',
        'is_image_illustration',
        'social_url',
        'public_contact',
        'is_contact_public',
        'verification_status',
        'village_area_verified',
        'is_active',
        'is_featured',
        'sort_order',
        'verified_at',
    ];

    /**
     * Ambil data katalog UMKM publik terpaginasi dengan pencarian dan filter kategori server-side.
     *
     * @return array{
     *     umkms: array{
     *         data: list<PublicUmkmPayload>,
     *         current_page: int,
     *         last_page: int,
     *         per_page: int,
     *         total: int,
     *         from: int|null,
     *         to: int|null,
     *         links: list<array{url: string|null, label: string, active: bool}>,
     *     },
     *     categories: list<string>,
     *     categoryCounts: array<string, int>,
     *     filters: array{
     *         search: string,
     *         category: string,
     *     },
     * }
     */
    public function getCatalogProps(string $rawSearch = '', string $rawCategory = '', int $rawPage = 1): array
    {
        $search = $this->normalizeSearch($rawSearch);
        $category = $this->normalizeCategory($rawCategory);
        $page = max(1, $rawPage);

        $version = $this->resolveCacheVersion();
        $cacheKey = sprintf(
            'portal.public_umkms.v%s.catalog.%s',
            $version,
            sha1(json_encode([
                'page' => $page,
                'search' => $search,
                'category' => $category,
            ], JSON_THROW_ON_ERROR)),
        );

        /** @var array{items: list<PublicUmkmPayload>, total: int} $cachedSlice */
        $cachedSlice = $this->rememberSafe(
            $cacheKey,
            fn (): array => $this->loadCatalogSlice($search, $category, $page),
            ['items' => [], 'total' => 0],
        );

        $paginator = new LengthAwarePaginator(
            items: $cachedSlice['items'],
            total: $cachedSlice['total'],
            perPage: self::PER_PAGE,
            currentPage: $page,
            options: [
                'path' => route('umkm.index', absolute: false),
            ],
        );

        $queryParams = array_filter([
            'search' => $search !== '' ? $search : null,
            'category' => $category !== 'all' ? $category : null,
        ], static fn (?string $value): bool => $value !== null);

        if ($queryParams !== []) {
            $paginator->appends($queryParams);
        }

        /** @var array<string, mixed> $serializedPaginator */
        $serializedPaginator = $paginator->toArray();

        /** @var list<array{url: string|null, label: string, active: bool}> $links */
        $links = array_values(array_map(
            static fn (array $link): array => [
                'url' => is_string($link['url'] ?? null) ? $link['url'] : null,
                'label' => (string) ($link['label'] ?? ''),
                'active' => (bool) ($link['active'] ?? false),
            ],
            is_array($serializedPaginator['links'] ?? null) ? $serializedPaginator['links'] : [],
        ));

        return [
            'umkms' => [
                'data' => $cachedSlice['items'],
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'links' => $links,
            ],
            'categories' => Umkm::CATEGORIES,
            'categoryCounts' => $this->getCategoryCounts($version),
            'filters' => [
                'search' => $search,
                'category' => $category,
            ],
        ];
    }

    /**
     * Ambil detail UMKM publik beserta maksimal 3 UMKM terkait berkategori sama.
     * Mengembalikan null jika slug tidak ditemukan atau tidak memenuhi syarat publikasi.
     *
     * @return array{
     *     umkm: PublicUmkmPayload,
     *     relatedUmkms: list<PublicUmkmPayload>,
     * }|null
     */
    public function getDetailProps(string $slug): ?array
    {
        $normalizedSlug = trim(strtolower($slug));

        if ($normalizedSlug === '') {
            return null;
        }

        $version = $this->resolveCacheVersion();
        $cacheKey = sprintf('portal.public_umkms.v%s.detail.%s', $version, sha1($normalizedSlug));

        return $this->rememberSafe(
            $cacheKey,
            fn (): ?array => $this->loadDetailFromDatabase($normalizedSlug),
            null,
        );
    }

    /**
     * Ambil maksimal 4 UMKM publik untuk ditampilkan pada bagian UMKM beranda.
     *
     * @return list<PublicUmkmPayload>
     */
    public function getHomePreviewProps(int $limit = self::HOME_PREVIEW_LIMIT): array
    {
        $normalizedLimit = max(1, min(12, $limit));
        $version = $this->resolveCacheVersion();
        $cacheKey = sprintf('portal.public_umkms.v%s.home.%d', $version, $normalizedLimit);

        return $this->rememberSafe(
            $cacheKey,
            fn (): array => $this->loadHomePreviewFromDatabase($normalizedLimit),
            [],
        );
    }

    /**
     * Ambil snapshot UMKM layak tayang secara langsung tanpa menyentuh cache
     * untuk disusun ulang oleh basis pengetahuan PepeBot.
     *
     * @return array{
     *     available: bool,
     *     total: int,
     *     category_counts: array<string, int>,
     *     items: list<PublicUmkmPayload>,
     * }
     */
    public function getKnowledgeBaseSnapshot(): array
    {
        $defaultCounts = [];

        foreach (Umkm::CATEGORIES as $category) {
            $defaultCounts[$category] = 0;
        }

        try {
            $records = Umkm::query()
                ->publiclyVisible()
                ->select(self::PUBLIC_SELECT_COLUMNS)
                ->orderBy('sort_order')
                ->latest('verified_at')
                ->orderBy('id')
                ->get();

            $items = [];
            $counts = $defaultCounts;

            foreach ($records as $record) {
                $payload = $record->toPublicCatalogArray();
                $items[] = $payload;

                if (array_key_exists($payload['category'], $counts)) {
                    $counts[$payload['category']]++;
                }
            }

            return [
                'available' => true,
                'total' => count($items),
                'category_counts' => $counts,
                'items' => $items,
            ];
        } catch (Throwable $exception) {
            Log::warning('Failed to load public UMKM snapshot for PepeBot knowledge base.', [
                'exception' => $exception::class,
            ]);

            return [
                'available' => false,
                'total' => 0,
                'category_counts' => $defaultCounts,
                'items' => [],
            ];
        }
    }

    /**
     * Invalidasi seluruh cache publik UMKM melalui pembaruan versi cache atomik.
     */
    public function clearCache(): void
    {
        try {
            Cache::forever(self::CACHE_VERSION_KEY, (string) Str::uuid());
        } catch (Throwable $exception) {
            Log::warning('Failed to rotate public UMKM cache version.', [
                'exception' => $exception::class,
            ]);
        }
    }

    public function normalizeSearch(string $rawSearch): string
    {
        return mb_substr(trim($rawSearch), 0, 100);
    }

    public function normalizeCategory(string $rawCategory): string
    {
        $trimmed = trim($rawCategory);

        if ($trimmed === '' || strtolower($trimmed) === 'all' || strtolower($trimmed) === 'semua') {
            return 'all';
        }

        return in_array($trimmed, Umkm::CATEGORIES, true) ? $trimmed : 'all';
    }

    /**
     * @return array{items: list<PublicUmkmPayload>, total: int}
     */
    protected function loadCatalogSlice(string $search, string $category, int $page): array
    {
        $query = Umkm::query()
            ->publiclyVisible()
            ->select(self::PUBLIC_SELECT_COLUMNS);

        if ($search !== '') {
            $escaped = $this->escapeLikePattern($search);
            $likeTerm = "%{$escaped}%";

            $query->where(static function ($subQuery) use ($likeTerm): void {
                $subQuery->whereRaw("name LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("short_description LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("address LIKE ? ESCAPE '!'", [$likeTerm]);
            });
        }

        if ($category !== 'all') {
            $query->where('category', $category);
        }

        $total = (clone $query)->count();
        $records = $query
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('verified_at')
            ->orderBy('id')
            ->forPage($page, self::PER_PAGE)
            ->get();

        $items = [];

        foreach ($records as $record) {
            $items[] = $record->toPublicCatalogArray();
        }

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    /**
     * @return array{
     *     umkm: PublicUmkmPayload,
     *     relatedUmkms: list<PublicUmkmPayload>,
     * }|null
     */
    protected function loadDetailFromDatabase(string $normalizedSlug): ?array
    {
        $target = Umkm::query()
            ->publiclyVisible()
            ->select(self::PUBLIC_SELECT_COLUMNS)
            ->where('slug', $normalizedSlug)
            ->first();

        if (! $target instanceof Umkm) {
            return null;
        }

        $relatedRecords = Umkm::query()
            ->publiclyVisible()
            ->select(self::PUBLIC_SELECT_COLUMNS)
            ->where('id', '!=', $target->id)
            ->where('category', $target->category)
            ->orderBy('sort_order')
            ->latest('verified_at')
            ->orderBy('id')
            ->limit(3)
            ->get();

        $relatedUmkms = [];

        foreach ($relatedRecords as $related) {
            $relatedUmkms[] = $related->toPublicCatalogArray();
        }

        return [
            'umkm' => $target->toPublicCatalogArray(),
            'relatedUmkms' => $relatedUmkms,
        ];
    }

    /**
     * @return list<PublicUmkmPayload>
     */
    protected function loadHomePreviewFromDatabase(int $limit): array
    {
        $records = Umkm::query()
            ->publiclyVisible()
            ->select(self::PUBLIC_SELECT_COLUMNS)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('verified_at')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $items = [];

        foreach ($records as $record) {
            $items[] = $record->toPublicCatalogArray();
        }

        return $items;
    }

    /**
     * @return array<string, int>
     */
    protected function getCategoryCounts(string $version): array
    {
        $cacheKey = sprintf('portal.public_umkms.v%s.categories', $version);

        $defaultCounts = ['all' => 0];
        foreach (Umkm::CATEGORIES as $category) {
            $defaultCounts[$category] = 0;
        }

        return $this->rememberSafe(
            $cacheKey,
            function () use ($defaultCounts): array {
                $grouped = Umkm::query()
                    ->publiclyVisible()
                    ->selectRaw('category, COUNT(*) as aggregate')
                    ->groupBy('category')
                    ->pluck('aggregate', 'category');

                $counts = $defaultCounts;
                $total = 0;

                foreach (Umkm::CATEGORIES as $category) {
                    $count = (int) ($grouped[$category] ?? 0);
                    $counts[$category] = $count;
                    $total += $count;
                }

                $counts['all'] = $total;

                return $counts;
            },
            $defaultCounts,
        );
    }

    protected function resolveCacheVersion(): string
    {
        try {
            $existing = Cache::get(self::CACHE_VERSION_KEY);

            if (is_string($existing) && $existing !== '') {
                return $existing;
            }

            $initial = (string) Str::uuid();
            Cache::forever(self::CACHE_VERSION_KEY, $initial);

            return $initial;
        } catch (Throwable $exception) {
            Log::warning('Failed to read public UMKM cache version; using ephemeral key.', [
                'exception' => $exception::class,
            ]);

            return 'ephemeral';
        }
    }

    /**
     * @template T
     *
     * @param  callable(): T  $loader
     * @param  T  $fallback
     * @return T
     */
    protected function rememberSafe(string $key, callable $loader, mixed $fallback): mixed
    {
        try {
            return Cache::remember(
                $key,
                now()->addSeconds(self::CACHE_TTL_SECONDS),
                $loader(...),
            );
        } catch (Throwable $exception) {
            Log::warning('Failed to resolve public UMKM data via cache; trying database directly.', [
                'key' => $key,
                'exception' => $exception::class,
            ]);
        }

        try {
            return $loader();
        } catch (Throwable $exception) {
            Log::warning('Failed to load public UMKM data from database; returning fallback.', [
                'key' => $key,
                'exception' => $exception::class,
            ]);

            return $fallback;
        }
    }

    private function escapeLikePattern(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
