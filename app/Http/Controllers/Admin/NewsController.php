<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNewsRequest;
use App\Http\Requests\Admin\UpdateNewsRequest;
use App\Models\News;
use App\Services\Media\PublicImageStorage;
use App\Services\Portal\HtmlContentSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class NewsController extends Controller
{
    public function __construct(
        public PublicImageStorage $imageStorage,
        public HtmlContentSanitizer $sanitizer,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', News::class);

        $search = trim($request->string('search')->toString());
        $category = trim($request->string('category')->toString());
        $status = trim($request->string('status')->toString());

        $normalizedStatus = in_array($status, ['published', 'draft', 'trashed'], true)
            ? $status
            : 'all';

        $query = match ($normalizedStatus) {
            'trashed' => News::onlyTrashed(),
            'published' => News::query()->where('status', News::STATUS_PUBLISHED),
            'draft' => News::query()->where('status', News::STATUS_DRAFT),
            default => News::query(),
        };

        if ($search !== '') {
            $escapedSearch = $this->escapeLikePattern($search);
            $likeTerm = "%{$escapedSearch}%";

            $query->where(function (Builder $subQuery) use ($likeTerm): void {
                $subQuery->whereRaw("title LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("excerpt LIKE ? ESCAPE '!'", [$likeTerm]);
            });
        }

        if ($category !== '' && $category !== 'all' && in_array($category, News::CATEGORIES, true)) {
            $query->where('category', $category);
        } else {
            $category = 'all';
        }

        $paginator = $query
            ->with(['updater:id,name'])
            ->select([
                'id',
                'title',
                'slug',
                'category',
                'image_path',
                'published_at',
                'status',
                'is_featured',
                'updated_by',
                'updated_at',
                'deleted_at',
            ])
            ->orderByDesc('published_at')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if ($paginator->currentPage() > $paginator->lastPage()) {
            $redirectQuery = array_filter([
                'search' => $search !== '' ? $search : null,
                'category' => $category !== 'all' ? $category : null,
                'status' => $normalizedStatus !== 'all' ? $normalizedStatus : null,
                'page' => $paginator->lastPage() > 1 ? $paginator->lastPage() : null,
            ], static fn (mixed $value): bool => $value !== null);

            return to_route('admin.news.index', $redirectQuery);
        }

        $news = $paginator->through(fn (News $item): array => [
            'id' => $item->id,
            'title' => $item->title,
            'slug' => $item->slug,
            'category' => $item->category,
            'image_url' => $this->imageStorage->url($item->image_path),
            'published_at' => $item->published_at?->toISOString(),
            'published_date' => $item->published_at?->format('d M Y'),
            'status' => $item->status,
            'is_featured' => (bool) $item->is_featured,
            'updated_at' => $item->updated_at?->toISOString(),
            'deleted_at' => $item->deleted_at?->toISOString(),
            'updater' => $item->updater !== null
                ? ['id' => $item->updater->id, 'name' => $item->updater->name]
                : null,
        ]);

        return Inertia::render('admin/news/index', [
            'news' => $news,
            'categories' => News::CATEGORIES,
            'filters' => [
                'search' => $search,
                'category' => $category,
                'status' => $normalizedStatus,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', News::class);

        return Inertia::render('admin/news/create', [
            'categories' => News::CATEGORIES,
        ]);
    }

    public function store(StoreNewsRequest $request): RedirectResponse
    {
        Gate::authorize('create', News::class);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $sanitizedContent = $this->sanitizer->sanitize((string) $validated['content']);

        $this->persistNews(
            news: null,
            attributes: [
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'category' => $validated['category'],
                'excerpt' => $validated['excerpt'],
                'content' => $sanitizedContent,
                'published_at' => $validated['published_at'],
                'status' => $validated['status'],
                'author' => $validated['author'] ?? 'Admin Desa Pepe',
                'source_name' => $validated['source_name'] ?? null,
                'source_url' => $validated['source_url'] ?? null,
                'read_time' => News::estimateReadTime($sanitizedContent),
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ],
            imageFile: $request->file('image'),
            removeImage: false,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Berita berhasil ditambahkan.',
        ]);

        return to_route('admin.news.index');
    }

    public function edit(News $news): Response
    {
        Gate::authorize('update', $news);

        $news->loadMissing(['creator:id,name', 'updater:id,name']);

        return Inertia::render('admin/news/edit', [
            'newsItem' => [
                'id' => $news->id,
                'title' => $news->title,
                'slug' => $news->slug,
                'category' => $news->category,
                'excerpt' => $news->excerpt,
                'content' => $news->content,
                'image_url' => $this->imageStorage->url($news->image_path),
                'image_attribution' => $news->image_attribution,
                'published_at' => $news->published_at?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'status' => $news->status,
                'author' => $news->author,
                'source_name' => $news->source_name,
                'source_url' => $news->source_url,
                'is_featured' => (bool) $news->is_featured,
                'created_at' => $news->created_at?->toISOString(),
                'updated_at' => $news->updated_at?->toISOString(),
                'creator' => $news->creator !== null
                    ? ['id' => $news->creator->id, 'name' => $news->creator->name]
                    : null,
                'updater' => $news->updater !== null
                    ? ['id' => $news->updater->id, 'name' => $news->updater->name]
                    : null,
            ],
            'categories' => News::CATEGORIES,
        ]);
    }

    public function update(UpdateNewsRequest $request, News $news): RedirectResponse
    {
        Gate::authorize('update', $news);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $sanitizedContent = $this->sanitizer->sanitize((string) $validated['content']);

        $this->persistNews(
            news: $news,
            attributes: [
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'category' => $validated['category'],
                'excerpt' => $validated['excerpt'],
                'content' => $sanitizedContent,
                'published_at' => $validated['published_at'],
                'status' => $validated['status'],
                'author' => $validated['author'] ?? 'Admin Desa Pepe',
                'source_name' => $validated['source_name'] ?? null,
                'source_url' => $validated['source_url'] ?? null,
                'read_time' => News::estimateReadTime($sanitizedContent),
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'updated_by' => $request->user()?->id,
            ],
            imageFile: $request->file('image'),
            removeImage: $request->boolean('remove_image'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Berita berhasil diperbarui.',
        ]);

        return to_route('admin.news.index');
    }

    public function destroy(Request $request, News $news): RedirectResponse
    {
        Gate::authorize('delete', $news);

        $news->status = News::STATUS_DRAFT;
        $news->updated_by = $request->user()?->id;
        $news->save();
        $news->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Berita berhasil dipindahkan ke arsip terhapus.',
        ]);

        return to_route('admin.news.index');
    }

    public function restore(Request $request, News $news): RedirectResponse
    {
        Gate::authorize('restore', $news);

        $news->status = News::STATUS_DRAFT;
        $news->updated_by = $request->user()?->id;

        if ($news->trashed()) {
            $news->restore();
        } else {
            $news->save();
        }

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Berita dipulihkan dalam status Draft.',
        ]);

        return redirect()->back(fallback: route('admin.news.index'));
    }

    public function forceDestroy(News $news): RedirectResponse
    {
        Gate::authorize('forceDelete', $news);

        $imagePath = $news->image_path;
        $newsId = $news->id;

        DB::transaction(static function () use ($news): void {
            $news->forceDelete();
        });

        $this->deleteImageIfUnreferenced($imagePath, $newsId);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Berita berhasil dihapus permanen.',
        ]);

        return redirect()->back(fallback: route('admin.news.index'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function persistNews(
        ?News $news,
        array $attributes,
        ?UploadedFile $imageFile,
        bool $removeImage,
    ): News {
        $oldImagePath = $news?->image_path;
        $uploadedPath = $imageFile !== null
            ? $this->imageStorage->store($imageFile, 'portal/berita')
            : null;

        $targetImagePath = match (true) {
            $uploadedPath !== null => $uploadedPath,
            $removeImage => null,
            default => $oldImagePath,
        };

        $clearAttribution = $uploadedPath !== null || $removeImage;

        try {
            $saved = DB::transaction(static function () use ($news, $attributes, $targetImagePath, $clearAttribution): News {
                $model = $news ?? new News;
                $model->fill($attributes);
                $model->image_path = $targetImagePath;

                if ($clearAttribution) {
                    $model->image_attribution = null;
                    $model->image_source_url = null;
                }

                $model->save();

                return $model;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                $this->imageStorage->delete($uploadedPath);
            }

            throw $exception;
        }

        if ($oldImagePath !== null && $oldImagePath !== $targetImagePath) {
            $this->deleteImageIfUnreferenced($oldImagePath, $saved->id);
        }

        return $saved;
    }

    private function deleteImageIfUnreferenced(?string $path, int $excludeNewsId): void
    {
        if (! is_string($path) || trim($path) === '') {
            return;
        }

        $isStillUsed = News::withTrashed()
            ->where('id', '!=', $excludeNewsId)
            ->where('image_path', $path)
            ->exists();

        if (! $isStillUsed) {
            $this->imageStorage->delete($path);
        }
    }

    private function escapeLikePattern(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
