<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreActivityRequest;
use App\Http\Requests\Admin\UpdateActivityRequest;
use App\Models\News;
use App\Models\VillageActivity;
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

class VillageActivityController extends Controller
{
    public function __construct(
        public PublicImageStorage $imageStorage,
        public HtmlContentSanitizer $sanitizer,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', VillageActivity::class);

        $search = trim($request->string('search')->toString());
        $category = trim($request->string('category')->toString());
        $status = trim($request->string('status')->toString());

        $normalizedStatus = in_array($status, ['published', 'draft', 'trashed'], true)
            ? $status
            : 'all';

        $query = match ($normalizedStatus) {
            'trashed' => VillageActivity::onlyTrashed(),
            'published' => VillageActivity::query()->where('publication_status', VillageActivity::PUBLICATION_PUBLISHED),
            'draft' => VillageActivity::query()->where('publication_status', VillageActivity::PUBLICATION_DRAFT),
            default => VillageActivity::query(),
        };

        if ($search !== '') {
            $escapedSearch = $this->escapeLikePattern($search);
            $likeTerm = "%{$escapedSearch}%";

            $query->where(function (Builder $subQuery) use ($likeTerm): void {
                $subQuery->whereRaw("title LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("location LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("summary LIKE ? ESCAPE '!'", [$likeTerm]);
            });
        }

        if ($category !== '' && $category !== 'all' && in_array($category, VillageActivity::CATEGORIES, true)) {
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
                'activity_date',
                'date_label',
                'start_time',
                'end_time',
                'time_label',
                'location',
                'image_path',
                'publication_status',
                'is_featured',
                'updated_by',
                'updated_at',
                'deleted_at',
            ])
            ->orderByDesc('activity_date')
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

            return to_route('admin.activities.index', $redirectQuery);
        }

        $activities = $paginator->through(fn (VillageActivity $item): array => [
            'id' => $item->id,
            'title' => $item->title,
            'slug' => $item->slug,
            'category' => $item->category,
            'image_url' => $this->imageStorage->url($item->image_path),
            'activity_date' => $item->activity_date?->format('Y-m-d'),
            'date_display' => $item->date_label ?: $item->activity_date?->translatedFormat('j M Y'),
            'time_display' => $item->resolvedTimeLabel(),
            'location' => $item->location,
            'publication_status' => $item->publication_status,
            'time_status' => $item->resolveTimeStatus(),
            'is_featured' => (bool) $item->is_featured,
            'updated_at' => $item->updated_at?->toISOString(),
            'deleted_at' => $item->deleted_at?->toISOString(),
            'updater' => $item->updater !== null
                ? ['id' => $item->updater->id, 'name' => $item->updater->name]
                : null,
        ]);

        return Inertia::render('admin/activities/index', [
            'activities' => $activities,
            'categories' => VillageActivity::CATEGORIES,
            'filters' => [
                'search' => $search,
                'category' => $category,
                'status' => $normalizedStatus,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', VillageActivity::class);

        return Inertia::render('admin/activities/create', [
            'categories' => VillageActivity::CATEGORIES,
        ]);
    }

    public function store(StoreActivityRequest $request): RedirectResponse
    {
        Gate::authorize('create', VillageActivity::class);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $sanitizedDescription = $this->sanitizer->sanitize((string) $validated['description']);

        $this->persistActivity(
            activity: null,
            attributes: [
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'category' => $validated['category'],
                'summary' => $validated['summary'],
                'description' => $sanitizedDescription,
                'activity_date' => $validated['activity_date'],
                'date_label' => $validated['date_label'] ?? null,
                'start_time' => $validated['start_time'] ?? null,
                'end_time' => $validated['end_time'] ?? null,
                'time_label' => $validated['time_label'] ?? null,
                'location' => $validated['location'],
                'organizer' => $validated['organizer'] ?? 'Pemerintah Desa Pepe',
                'image_attribution' => $validated['image_attribution'] ?? null,
                'image_source_url' => $validated['image_source_url'] ?? null,
                'source_name' => $validated['source_name'] ?? null,
                'source_url' => $validated['source_url'] ?? null,
                'publication_status' => $validated['publication_status'],
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'created_by' => $request->user()?->id,
                'updated_by' => $request->user()?->id,
            ],
            imageFile: $request->file('image'),
            removeImage: false,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kegiatan desa berhasil ditambahkan.',
        ]);

        return to_route('admin.activities.index');
    }

    public function edit(VillageActivity $activity): Response
    {
        Gate::authorize('update', $activity);

        $activity->loadMissing(['creator:id,name', 'updater:id,name']);

        return Inertia::render('admin/activities/edit', [
            'activityItem' => [
                'id' => $activity->id,
                'title' => $activity->title,
                'slug' => $activity->slug,
                'category' => $activity->category,
                'summary' => $activity->summary,
                'description' => $activity->description,
                'activity_date' => $activity->activity_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'date_label' => $activity->date_label,
                'start_time' => $this->formatTimeInput($activity->start_time),
                'end_time' => $this->formatTimeInput($activity->end_time),
                'time_label' => $activity->time_label,
                'location' => $activity->location,
                'organizer' => $activity->organizer,
                'image_url' => $this->imageStorage->url($activity->image_path),
                'image_attribution' => $activity->image_attribution,
                'image_source_url' => $activity->image_source_url,
                'source_name' => $activity->source_name,
                'source_url' => $activity->source_url,
                'publication_status' => $activity->publication_status,
                'is_featured' => (bool) $activity->is_featured,
                'created_at' => $activity->created_at?->toISOString(),
                'updated_at' => $activity->updated_at?->toISOString(),
                'creator' => $activity->creator !== null
                    ? ['id' => $activity->creator->id, 'name' => $activity->creator->name]
                    : null,
                'updater' => $activity->updater !== null
                    ? ['id' => $activity->updater->id, 'name' => $activity->updater->name]
                    : null,
            ],
            'categories' => VillageActivity::CATEGORIES,
        ]);
    }

    public function update(UpdateActivityRequest $request, VillageActivity $activity): RedirectResponse
    {
        Gate::authorize('update', $activity);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $sanitizedDescription = $this->sanitizer->sanitize((string) $validated['description']);

        $this->persistActivity(
            activity: $activity,
            attributes: [
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'category' => $validated['category'],
                'summary' => $validated['summary'],
                'description' => $sanitizedDescription,
                'activity_date' => $validated['activity_date'],
                'date_label' => $validated['date_label'] ?? null,
                'start_time' => $validated['start_time'] ?? null,
                'end_time' => $validated['end_time'] ?? null,
                'time_label' => $validated['time_label'] ?? null,
                'location' => $validated['location'],
                'organizer' => $validated['organizer'] ?? 'Pemerintah Desa Pepe',
                'image_attribution' => $validated['image_attribution'] ?? null,
                'image_source_url' => $validated['image_source_url'] ?? null,
                'source_name' => $validated['source_name'] ?? null,
                'source_url' => $validated['source_url'] ?? null,
                'publication_status' => $validated['publication_status'],
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'updated_by' => $request->user()?->id,
            ],
            imageFile: $request->file('image'),
            removeImage: $request->boolean('remove_image'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kegiatan desa berhasil diperbarui.',
        ]);

        return to_route('admin.activities.index');
    }

    public function destroy(Request $request, VillageActivity $activity): RedirectResponse
    {
        Gate::authorize('delete', $activity);

        $activity->publication_status = VillageActivity::PUBLICATION_DRAFT;
        $activity->updated_by = $request->user()?->id;
        $activity->save();
        $activity->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kegiatan desa berhasil dipindahkan ke arsip terhapus.',
        ]);

        return to_route('admin.activities.index');
    }

    public function restore(Request $request, VillageActivity $activity): RedirectResponse
    {
        Gate::authorize('restore', $activity);

        $activity->publication_status = VillageActivity::PUBLICATION_DRAFT;
        $activity->updated_by = $request->user()?->id;

        if ($activity->trashed()) {
            $activity->restore();
        } else {
            $activity->save();
        }

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Kegiatan desa dipulihkan dalam status Draft.',
        ]);

        return redirect()->back(fallback: route('admin.activities.index'));
    }

    public function forceDestroy(VillageActivity $activity): RedirectResponse
    {
        Gate::authorize('forceDelete', $activity);

        $imagePath = $activity->image_path;
        $activityId = $activity->id;

        DB::transaction(static function () use ($activity): void {
            $activity->forceDelete();
        });

        $this->deleteImageIfUnreferenced($imagePath, $activityId);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kegiatan desa berhasil dihapus permanen.',
        ]);

        return redirect()->back(fallback: route('admin.activities.index'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function persistActivity(
        ?VillageActivity $activity,
        array $attributes,
        ?UploadedFile $imageFile,
        bool $removeImage,
    ): VillageActivity {
        $oldImagePath = $activity?->image_path;
        $uploadedPath = $imageFile !== null
            ? $this->imageStorage->store($imageFile, 'portal/kegiatan')
            : null;

        $targetImagePath = match (true) {
            $uploadedPath !== null => $uploadedPath,
            $removeImage => null,
            default => $oldImagePath,
        };

        try {
            $saved = DB::transaction(static function () use ($activity, $attributes, $targetImagePath): VillageActivity {
                $model = $activity ?? new VillageActivity;
                $model->fill($attributes);
                $model->image_path = $targetImagePath;

                if ($targetImagePath === null) {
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

    private function deleteImageIfUnreferenced(?string $path, int $excludeActivityId): void
    {
        if (! is_string($path) || trim($path) === '') {
            return;
        }

        $usedByOtherActivity = VillageActivity::withTrashed()
            ->where('id', '!=', $excludeActivityId)
            ->where('image_path', $path)
            ->exists();

        $usedByNews = News::withTrashed()
            ->where('image_path', $path)
            ->exists();

        if (! $usedByOtherActivity && ! $usedByNews) {
            $this->imageStorage->delete($path);
        }
    }

    private function formatTimeInput(?string $time): ?string
    {
        if (! is_string($time) || trim($time) === '') {
            return null;
        }

        return substr(trim($time), 0, 5);
    }

    private function escapeLikePattern(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
