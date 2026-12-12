<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVillageServiceRequest;
use App\Http\Requests\Admin\UpdateVillageServiceRequest;
use App\Models\VillageService;
use App\Models\VillageServiceSubService;
use App\Services\Portal\PublicVillageServiceProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class VillageServiceController extends Controller
{
    public function __construct(public PublicVillageServiceProvider $publicServiceProvider) {}

    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', VillageService::class);

        $search = trim($request->string('search')->toString());
        $category = trim($request->string('category')->toString());
        $channel = trim($request->string('channel')->toString());
        $verification = trim($request->string('verification')->toString());
        $status = trim($request->string('status')->toString());

        $normalizedChannel = in_array($channel, VillageService::CHANNELS, true)
            ? $channel
            : 'all';
        $normalizedVerification = in_array($verification, ['verified', 'unverified'], true)
            ? $verification
            : 'all';
        $normalizedStatus = in_array($status, ['active', 'inactive', 'trashed'], true)
            ? $status
            : 'all';

        $query = match ($normalizedStatus) {
            'trashed' => VillageService::onlyTrashed(),
            'active' => VillageService::query()->where('is_active', true),
            'inactive' => VillageService::query()->where('is_active', false),
            default => VillageService::query(),
        };

        if ($search !== '') {
            $escapedSearch = $this->escapeLikePattern($search);
            $likeTerm = "%{$escapedSearch}%";

            $query->where(function (Builder $subQuery) use ($likeTerm): void {
                $subQuery->whereRaw("title LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("short_description LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$likeTerm]);
            });
        }

        if ($category !== '' && $category !== 'all' && in_array($category, VillageService::CATEGORIES, true)) {
            $query->where('category', $category);
        } else {
            $category = 'all';
        }

        if ($normalizedChannel !== 'all') {
            $query->where('service_channel', $normalizedChannel);
        }

        if ($normalizedVerification === 'verified') {
            $query->where('is_verified', true);
        } elseif ($normalizedVerification === 'unverified') {
            $query->where('is_verified', false);
        }

        $paginator = $query
            ->with(['verifier:id,name'])
            ->withCount('subServices')
            ->select([
                'id',
                'title',
                'slug',
                'category',
                'service_channel',
                'is_featured',
                'sort_order',
                'is_active',
                'is_verified',
                'verified_by',
                'verified_at',
                'updated_at',
                'deleted_at',
            ])
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if ($paginator->currentPage() > $paginator->lastPage()) {
            $redirectQuery = array_filter([
                'search' => $search !== '' ? $search : null,
                'category' => $category !== 'all' ? $category : null,
                'channel' => $normalizedChannel !== 'all' ? $normalizedChannel : null,
                'verification' => $normalizedVerification !== 'all' ? $normalizedVerification : null,
                'status' => $normalizedStatus !== 'all' ? $normalizedStatus : null,
                'page' => $paginator->lastPage() > 1 ? $paginator->lastPage() : null,
            ], static fn (mixed $value): bool => $value !== null);

            return to_route('admin.services.index', $redirectQuery);
        }

        $services = $paginator->through(static fn (VillageService $item): array => [
            'id' => $item->id,
            'title' => $item->title,
            'slug' => $item->slug,
            'category' => $item->category,
            'service_channel' => $item->service_channel,
            'sub_services_count' => (int) ($item->sub_services_count ?? 0),
            'is_featured' => (bool) $item->is_featured,
            'sort_order' => (int) $item->sort_order,
            'is_active' => (bool) $item->is_active,
            'is_verified' => (bool) $item->is_verified,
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

        return Inertia::render('admin/services/index', [
            'services' => $services,
            'categories' => VillageService::CATEGORIES,
            'channels' => $this->channelOptions(),
            'filters' => [
                'search' => $search,
                'category' => $category,
                'channel' => $normalizedChannel,
                'verification' => $normalizedVerification,
                'status' => $normalizedStatus,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', VillageService::class);

        return Inertia::render('admin/services/create', [
            'categories' => VillageService::CATEGORIES,
            'channels' => $this->channelOptions(),
            'requirementTypes' => $this->requirementTypeOptions(),
            'defaultPlavonUrl' => VillageService::PLAVON_URL,
        ]);
    }

    public function store(StoreVillageServiceRequest $request): RedirectResponse
    {
        Gate::authorize('create', VillageService::class);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        DB::transaction(function () use ($request, $validated): void {
            $channel = (string) ($validated['service_channel'] ?? VillageService::CHANNEL_KANTOR_DESA);
            $externalUrl = $validated['external_url'] ?? ($channel === VillageService::CHANNEL_PLAVON ? VillageService::PLAVON_URL : null);

            $service = new VillageService([
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'category' => $validated['category'],
                'service_channel' => $channel,
                'short_description' => $validated['short_description'],
                'description' => $validated['description'],
                'requirements' => $validated['requirements'],
                'requirement_items' => $validated['requirement_items'] ?? null,
                'procedures' => $validated['procedures'],
                'estimated_duration' => $validated['estimated_duration'] ?? null,
                'fee_information' => $validated['fee_information'] ?? null,
                'additional_info' => $validated['additional_info'] ?? null,
                'special_notes' => $validated['special_notes'] ?? null,
                'external_url' => $externalUrl,
                'is_featured' => (bool) ($validated['is_featured'] ?? false),
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            // Field audit & verifikasi ditetapkan penuh oleh server.
            $service->is_verified = false;
            $service->verified_by = null;
            $service->verified_at = null;
            $service->created_by = $request->user()?->id;
            $service->updated_by = $request->user()?->id;
            $service->save();

            if (array_key_exists('sub_services', $validated) && is_array($validated['sub_services'])) {
                $this->syncSubServices($service, $validated['sub_services']);
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Layanan desa berhasil ditambahkan.',
        ]);

        return to_route('admin.services.index');
    }

    public function edit(VillageService $service): Response
    {
        Gate::authorize('update', $service);

        $service->loadMissing([
            'creator:id,name',
            'updater:id,name',
            'verifier:id,name',
            'subServices',
        ]);

        return Inertia::render('admin/services/edit', [
            'service' => [
                'id' => $service->id,
                'title' => $service->title,
                'slug' => $service->slug,
                'category' => $service->category,
                'service_channel' => $service->service_channel,
                'short_description' => $service->short_description,
                'description' => $service->description,
                'requirements' => $service->requirements,
                'requirement_items' => $service->requirement_items ?? [],
                'procedures' => $service->procedures,
                'estimated_duration' => $service->estimated_duration,
                'fee_information' => $service->fee_information,
                'additional_info' => $service->additional_info,
                'special_notes' => $service->special_notes ?? [],
                'external_url' => $service->external_url,
                'sub_services' => $service->subServices->map(static fn (VillageServiceSubService $sub): array => [
                    'id' => $sub->id,
                    'title' => $sub->title,
                    'slug' => $sub->slug,
                    'summary' => $sub->summary ?? '',
                    'action_note' => $sub->action_note ?? '',
                    'requirements' => $sub->requirements ?? [],
                    'procedures' => $sub->procedures ?? [],
                    'special_notes' => $sub->special_notes ?? [],
                    'sort_order' => (int) $sub->sort_order,
                    'is_active' => (bool) $sub->is_active,
                ])->values()->all(),
                'is_featured' => (bool) $service->is_featured,
                'sort_order' => (int) $service->sort_order,
                'is_verified' => (bool) $service->is_verified,
                'is_active' => (bool) $service->is_active,
                'verified_at' => $service->verified_at?->toISOString(),
                'created_at' => $service->created_at?->toISOString(),
                'updated_at' => $service->updated_at?->toISOString(),
                'creator' => $service->creator !== null
                    ? ['id' => $service->creator->id, 'name' => $service->creator->name]
                    : null,
                'updater' => $service->updater !== null
                    ? ['id' => $service->updater->id, 'name' => $service->updater->name]
                    : null,
                'verifier' => $service->verifier !== null
                    ? ['id' => $service->verifier->id, 'name' => $service->verifier->name]
                    : null,
            ],
            'categories' => VillageService::CATEGORIES,
            'channels' => $this->channelOptions(),
            'requirementTypes' => $this->requirementTypeOptions(),
            'defaultPlavonUrl' => VillageService::PLAVON_URL,
        ]);
    }

    public function update(UpdateVillageServiceRequest $request, VillageService $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        DB::transaction(function () use ($request, $service, $validated): void {
            $channel = array_key_exists('service_channel', $validated)
                ? (string) $validated['service_channel']
                : $service->service_channel;

            $externalUrl = array_key_exists('external_url', $validated)
                ? $validated['external_url']
                : $service->external_url;

            if ($channel === VillageService::CHANNEL_PLAVON && ($externalUrl === null || $externalUrl === '')) {
                $externalUrl = VillageService::PLAVON_URL;
            }

            $service->fill([
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'category' => $validated['category'],
                'service_channel' => $channel,
                'short_description' => $validated['short_description'],
                'description' => $validated['description'],
                'requirements' => $validated['requirements'],
                'requirement_items' => array_key_exists('requirement_items', $validated)
                    ? $validated['requirement_items']
                    : $service->requirement_items,
                'procedures' => $validated['procedures'],
                'estimated_duration' => $validated['estimated_duration'] ?? null,
                'fee_information' => $validated['fee_information'] ?? null,
                'additional_info' => $validated['additional_info'] ?? null,
                'special_notes' => array_key_exists('special_notes', $validated)
                    ? $validated['special_notes']
                    : $service->special_notes,
                'external_url' => $externalUrl,
                'is_featured' => array_key_exists('is_featured', $validated)
                    ? (bool) $validated['is_featured']
                    : (bool) $service->is_featured,
                'sort_order' => array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
                    ? (int) $validated['sort_order']
                    : (int) $service->sort_order,
                'is_active' => array_key_exists('is_active', $validated)
                    ? (bool) $validated['is_active']
                    : (bool) $service->is_active,
            ]);

            $service->updated_by = $request->user()?->id;
            $service->save();

            if (array_key_exists('sub_services', $validated) && is_array($validated['sub_services'])) {
                $this->syncSubServices($service, $validated['sub_services']);
                $this->publicServiceProvider->clearCache();
            }
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Layanan desa berhasil diperbarui.',
        ]);

        return to_route('admin.services.index');
    }

    public function verify(Request $request, VillageService $service): RedirectResponse
    {
        Gate::authorize('verify', $service);

        $service->is_verified = true;
        $service->verified_by = $request->user()?->id;
        $service->verified_at = now();
        $service->updated_by = $request->user()?->id;
        $service->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Layanan desa ditandai terverifikasi resmi.',
        ]);

        return redirect()->back(fallback: route('admin.services.index'));
    }

    public function unverify(Request $request, VillageService $service): RedirectResponse
    {
        Gate::authorize('verify', $service);

        $service->is_verified = false;
        $service->verified_by = null;
        $service->verified_at = null;
        $service->updated_by = $request->user()?->id;
        $service->save();

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Status verifikasi layanan desa dibatalkan.',
        ]);

        return redirect()->back(fallback: route('admin.services.index'));
    }

    public function toggleStatus(Request $request, VillageService $service): RedirectResponse
    {
        Gate::authorize('update', $service);

        $service->is_active = ! $service->is_active;
        $service->updated_by = $request->user()?->id;
        $service->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $service->is_active
                ? 'Layanan desa diaktifkan.'
                : 'Layanan desa dinonaktifkan.',
        ]);

        return redirect()->back(fallback: route('admin.services.index'));
    }

    public function destroy(Request $request, VillageService $service): RedirectResponse
    {
        Gate::authorize('delete', $service);

        $service->updated_by = $request->user()?->id;
        $service->save();
        $service->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Layanan desa dipindahkan ke arsip terhapus.',
        ]);

        return redirect()->back(fallback: route('admin.services.index'));
    }

    public function restore(Request $request, VillageService $service): RedirectResponse
    {
        Gate::authorize('restore', $service);

        $service->updated_by = $request->user()?->id;

        if ($service->trashed()) {
            $service->restore();
        } else {
            $service->save();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Layanan desa berhasil dipulihkan.',
        ]);

        return redirect()->back(fallback: route('admin.services.index'));
    }

    /**
     * @param  array<int, array<string, mixed>>  $subServicesData
     */
    private function syncSubServices(VillageService $service, array $subServicesData): void
    {
        $service->subServices()->delete();

        foreach ($subServicesData as $index => $sub) {
            $service->subServices()->create([
                'title' => $sub['title'],
                'slug' => $sub['slug'],
                'summary' => $sub['summary'] ?? null,
                'action_note' => $sub['action_note'] ?? null,
                'requirements' => $sub['requirements'],
                'procedures' => $sub['procedures'] ?? null,
                'special_notes' => $sub['special_notes'] ?? null,
                'sort_order' => (int) ($sub['sort_order'] ?? ($index + 1)),
                'is_active' => (bool) ($sub['is_active'] ?? true),
            ]);
        }
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function channelOptions(): array
    {
        return [
            [
                'value' => VillageService::CHANNEL_KANTOR_DESA,
                'label' => 'Kantor Desa Pepe (Administrasi Desa)',
            ],
            [
                'value' => VillageService::CHANNEL_PLAVON,
                'label' => 'PLAVON Sidoarjo (Adminduk)',
            ],
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function requirementTypeOptions(): array
    {
        return [
            ['value' => VillageService::REQUIREMENT_TYPE_MANDATORY, 'label' => 'Wajib'],
            ['value' => VillageService::REQUIREMENT_TYPE_CONDITIONAL, 'label' => 'Bersyarat'],
            ['value' => VillageService::REQUIREMENT_TYPE_OPTIONAL, 'label' => 'Opsional'],
        ];
    }

    private function escapeLikePattern(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
