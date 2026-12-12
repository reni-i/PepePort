<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVillageKnowledgeRequest;
use App\Http\Requests\Admin\UpdateVillageKnowledgeRequest;
use App\Models\VillageKnowledge;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class VillageKnowledgeController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', VillageKnowledge::class);

        $search = trim($request->string('search')->toString());
        $category = trim($request->string('category')->toString());
        $verification = trim($request->string('verification')->toString());
        $status = trim($request->string('status')->toString());

        $normalizedVerification = in_array($verification, ['verified', 'unverified'], true)
            ? $verification
            : 'all';
        $normalizedStatus = in_array($status, ['active', 'inactive', 'trashed'], true)
            ? $status
            : 'all';

        $query = match ($normalizedStatus) {
            'trashed' => VillageKnowledge::onlyTrashed(),
            'active' => VillageKnowledge::query()->where('is_active', true),
            'inactive' => VillageKnowledge::query()->where('is_active', false),
            default => VillageKnowledge::query(),
        };

        if ($search !== '') {
            $escapedSearch = $this->escapeLikePattern($search);
            $likeTerm = "%{$escapedSearch}%";
            $lowerLikeTerm = '%'.$this->escapeLikePattern(mb_strtolower($search, 'UTF-8')).'%';

            $query->where(function (Builder $subQuery) use ($likeTerm, $lowerLikeTerm): void {
                $subQuery->whereRaw("title LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("category LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("LOWER(CAST(keywords AS CHAR)) LIKE ? ESCAPE '!'", [$lowerLikeTerm]);
            });
        }

        if ($category !== '' && $category !== 'all') {
            $query->where('category', $category);
        }

        if ($normalizedVerification === 'verified') {
            $query->where('is_verified', true);
        } elseif ($normalizedVerification === 'unverified') {
            $query->where('is_verified', false);
        }

        $paginator = $query
            ->with(['verifier:id,name'])
            ->select([
                'id',
                'slug',
                'title',
                'category',
                'reference_url',
                'is_verified',
                'is_active',
                'source_type',
                'verified_by',
                'verified_at',
                'updated_at',
                'deleted_at',
            ])
            ->orderByDesc('is_verified')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if ($paginator->currentPage() > $paginator->lastPage()) {
            $redirectQuery = array_filter([
                'search' => $search !== '' ? $search : null,
                'category' => ($category !== '' && $category !== 'all') ? $category : null,
                'verification' => $normalizedVerification !== 'all' ? $normalizedVerification : null,
                'status' => $normalizedStatus !== 'all' ? $normalizedStatus : null,
                'page' => $paginator->lastPage() > 1 ? $paginator->lastPage() : null,
            ], static fn (mixed $value): bool => $value !== null);

            return to_route('admin.knowledge.index', $redirectQuery);
        }

        $knowledges = $paginator->through(static fn (VillageKnowledge $item): array => [
            'id' => $item->id,
            'slug' => $item->slug,
            'title' => $item->title,
            'category' => $item->category,
            'reference_url' => $item->reference_url,
            'is_verified' => (bool) $item->is_verified,
            'is_active' => (bool) $item->is_active,
            'source_type' => $item->source_type,
            'verified_at' => $item->verified_at?->toISOString(),
            'updated_at' => $item->updated_at?->toISOString(),
            'deleted_at' => $item->deleted_at?->toISOString(),
            'verifier' => $item->verifier !== null
                ? [
                    'id' => $item->verifier->id,
                    'name' => $item->verifier->name,
                ]
                : null,
        ]);

        $categories = VillageKnowledge::withTrashed()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->values()
            ->all();

        return Inertia::render('admin/knowledge/index', [
            'knowledges' => $knowledges,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category' => $category !== '' ? $category : 'all',
                'verification' => $normalizedVerification,
                'status' => $normalizedStatus,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', VillageKnowledge::class);

        return Inertia::render('admin/knowledge/create');
    }

    public function store(StoreVillageKnowledgeRequest $request): RedirectResponse
    {
        Gate::authorize('create', VillageKnowledge::class);

        /** @var array{
         *     title: string,
         *     slug: string,
         *     category: string,
         *     reference_url?: string|null,
         *     keywords?: list<string>|null,
         *     summary: string,
         *     content?: string|null,
         *     is_active?: bool,
         * } $validated
         */
        $validated = $request->validated();

        $knowledge = new VillageKnowledge([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'category' => $validated['category'],
            'reference_url' => $validated['reference_url'] ?? null,
            'keywords' => $validated['keywords'] ?? [],
            'summary' => $validated['summary'],
            'content' => $validated['content'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        // Field audit, status verifikasi, dan sumber ditetapkan penuh oleh server.
        $knowledge->is_verified = false;
        $knowledge->verified_by = null;
        $knowledge->verified_at = null;
        $knowledge->source_type = 'manual';
        $knowledge->source_id = null;
        $knowledge->created_by = $request->user()?->id;
        $knowledge->updated_by = $request->user()?->id;
        $knowledge->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Basis pengetahuan berhasil ditambahkan.',
        ]);

        return to_route('admin.knowledge.index');
    }

    public function edit(VillageKnowledge $knowledge): Response
    {
        Gate::authorize('update', $knowledge);

        $knowledge->loadMissing(['creator:id,name', 'updater:id,name', 'verifier:id,name']);

        return Inertia::render('admin/knowledge/edit', [
            'knowledge' => [
                'id' => $knowledge->id,
                'slug' => $knowledge->slug,
                'title' => $knowledge->title,
                'category' => $knowledge->category,
                'reference_url' => $knowledge->reference_url,
                'keywords' => $knowledge->keywords,
                'summary' => $knowledge->summary,
                'content' => $knowledge->content,
                'is_verified' => (bool) $knowledge->is_verified,
                'is_active' => (bool) $knowledge->is_active,
                'source_type' => $knowledge->source_type,
                'verified_at' => $knowledge->verified_at?->toISOString(),
                'created_at' => $knowledge->created_at?->toISOString(),
                'updated_at' => $knowledge->updated_at?->toISOString(),
                'creator' => $knowledge->creator !== null
                    ? ['id' => $knowledge->creator->id, 'name' => $knowledge->creator->name]
                    : null,
                'updater' => $knowledge->updater !== null
                    ? ['id' => $knowledge->updater->id, 'name' => $knowledge->updater->name]
                    : null,
                'verifier' => $knowledge->verifier !== null
                    ? ['id' => $knowledge->verifier->id, 'name' => $knowledge->verifier->name]
                    : null,
            ],
        ]);
    }

    public function update(UpdateVillageKnowledgeRequest $request, VillageKnowledge $knowledge): RedirectResponse
    {
        Gate::authorize('update', $knowledge);

        /** @var array{
         *     title: string,
         *     slug: string,
         *     category: string,
         *     reference_url?: string|null,
         *     keywords?: list<string>|null,
         *     summary: string,
         *     content?: string|null,
         *     is_active?: bool,
         * } $validated
         */
        $validated = $request->validated();

        $knowledge->fill([
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'category' => $validated['category'],
            'reference_url' => $validated['reference_url'] ?? null,
            'keywords' => $validated['keywords'] ?? [],
            'summary' => $validated['summary'],
            'content' => $validated['content'] ?? null,
            'is_active' => array_key_exists('is_active', $validated)
                ? (bool) $validated['is_active']
                : (bool) $knowledge->is_active,
        ]);

        $knowledge->updated_by = $request->user()?->id;
        $knowledge->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Basis pengetahuan berhasil diperbarui.',
        ]);

        return to_route('admin.knowledge.index');
    }

    public function verify(Request $request, VillageKnowledge $knowledge): RedirectResponse
    {
        Gate::authorize('verify', $knowledge);

        $knowledge->is_verified = true;
        $knowledge->verified_by = $request->user()?->id;
        $knowledge->verified_at = now();
        $knowledge->updated_by = $request->user()?->id;
        $knowledge->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Basis pengetahuan ditandai terverifikasi resmi.',
        ]);

        return redirect()->back(fallback: route('admin.knowledge.index'));
    }

    public function unverify(Request $request, VillageKnowledge $knowledge): RedirectResponse
    {
        Gate::authorize('verify', $knowledge);

        $knowledge->is_verified = false;
        $knowledge->verified_by = null;
        $knowledge->verified_at = null;
        $knowledge->updated_by = $request->user()?->id;
        $knowledge->save();

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Status verifikasi basis pengetahuan dibatalkan.',
        ]);

        return redirect()->back(fallback: route('admin.knowledge.index'));
    }

    public function toggleActive(Request $request, VillageKnowledge $knowledge): RedirectResponse
    {
        Gate::authorize('update', $knowledge);

        $knowledge->is_active = ! $knowledge->is_active;
        $knowledge->updated_by = $request->user()?->id;
        $knowledge->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $knowledge->is_active
                ? 'Basis pengetahuan diaktifkan.'
                : 'Basis pengetahuan dinonaktifkan.',
        ]);

        return redirect()->back(fallback: route('admin.knowledge.index'));
    }

    public function destroy(Request $request, VillageKnowledge $knowledge): RedirectResponse
    {
        Gate::authorize('delete', $knowledge);

        $knowledge->updated_by = $request->user()?->id;
        $knowledge->save();
        $knowledge->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Basis pengetahuan dipindahkan ke arsip terhapus.',
        ]);

        return redirect()->back(fallback: route('admin.knowledge.index'));
    }

    public function restore(Request $request, VillageKnowledge $knowledge): RedirectResponse
    {
        Gate::authorize('restore', $knowledge);

        $knowledge->updated_by = $request->user()?->id;

        if ($knowledge->trashed()) {
            $knowledge->restore();
        } else {
            $knowledge->save();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Basis pengetahuan berhasil dipulihkan.',
        ]);

        return redirect()->back(fallback: route('admin.knowledge.index'));
    }

    private function escapeLikePattern(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
