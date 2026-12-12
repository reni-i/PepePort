<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UmkmVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUmkmRequest;
use App\Http\Requests\Admin\UpdateUmkmRequest;
use App\Http\Requests\Admin\UpdateUmkmStatusRequest;
use App\Http\Requests\Admin\VerifyUmkmRequest;
use App\Models\News;
use App\Models\Umkm;
use App\Models\VillageActivity;
use App\Services\Media\PublicImageStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class UmkmController extends Controller
{
    public function __construct(
        public PublicImageStorage $imageStorage,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Umkm::class);

        $search = trim($request->string('search')->toString());
        $category = trim($request->string('category')->toString());
        $verificationStatus = trim($request->string('verification_status')->toString());
        $activeFilter = trim($request->string('active_status')->toString());
        $areaFilter = trim($request->string('area_verified')->toString());

        $normalizedVerification = in_array($verificationStatus, UmkmVerificationStatus::values(), true)
            ? $verificationStatus
            : 'all';
        $normalizedActive = in_array($activeFilter, ['active', 'inactive', 'trashed'], true)
            ? $activeFilter
            : 'all';
        $normalizedArea = in_array($areaFilter, ['verified', 'unverified'], true)
            ? $areaFilter
            : 'all';

        $query = match ($normalizedActive) {
            'trashed' => Umkm::onlyTrashed(),
            'active' => Umkm::query()->where('is_active', true),
            'inactive' => Umkm::query()->where('is_active', false),
            default => Umkm::query(),
        };

        if ($search !== '') {
            $escapedSearch = $this->escapeLikePattern($search);
            $likeTerm = "%{$escapedSearch}%";

            $query->where(function (Builder $subQuery) use ($likeTerm): void {
                $subQuery->whereRaw("name LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("address LIKE ? ESCAPE '!'", [$likeTerm])
                    ->orWhereRaw("slug LIKE ? ESCAPE '!'", [$likeTerm]);
            });
        }

        if ($category !== '' && $category !== 'all' && in_array($category, Umkm::CATEGORIES, true)) {
            $query->where('category', $category);
        } else {
            $category = 'all';
        }

        if ($normalizedVerification !== 'all') {
            $query->where('verification_status', $normalizedVerification);
        }

        if ($normalizedArea === 'verified') {
            $query->where('village_area_verified', true);
        } elseif ($normalizedArea === 'unverified') {
            $query->where('village_area_verified', false);
        }

        $paginator = $query
            ->with(['verifier:id,name'])
            ->select([
                'id',
                'name',
                'slug',
                'category',
                'short_description',
                'description',
                'address',
                'image_path',
                'is_image_illustration',
                'discovery_source',
                'source_url',
                'confirmation_note',
                'verification_status',
                'village_area_verified',
                'is_contact_public',
                'is_active',
                'is_featured',
                'sort_order',
                'verified_by',
                'verified_at',
                'updated_at',
                'deleted_at',
            ])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('updated_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        if ($paginator->currentPage() > $paginator->lastPage()) {
            $redirectQuery = array_filter([
                'search' => $search !== '' ? $search : null,
                'category' => $category !== 'all' ? $category : null,
                'verification_status' => $normalizedVerification !== 'all' ? $normalizedVerification : null,
                'active_status' => $normalizedActive !== 'all' ? $normalizedActive : null,
                'area_verified' => $normalizedArea !== 'all' ? $normalizedArea : null,
                'page' => $paginator->lastPage() > 1 ? $paginator->lastPage() : null,
            ], static fn (mixed $value): bool => $value !== null);

            return to_route('admin.umkm.index', $redirectQuery);
        }

        $umkms = $paginator->through(fn (Umkm $item): array => [
            'id' => $item->id,
            'name' => $item->name,
            'slug' => $item->slug,
            'category' => $item->category,
            'short_description' => $item->short_description,
            'address' => $item->address,
            'image_url' => $this->imageStorage->url($item->image_path),
            'is_image_illustration' => (bool) $item->is_image_illustration,
            'discovery_source' => $item->discovery_source,
            'verification_status' => $item->verification_status->value,
            'verification_label' => $item->verification_status->label(),
            'village_area_verified' => (bool) $item->village_area_verified,
            'has_complete_data' => $item->hasCompleteData(),
            'is_contact_public' => (bool) $item->is_contact_public,
            'is_active' => (bool) $item->is_active,
            'is_featured' => (bool) $item->is_featured,
            'sort_order' => (int) $item->sort_order,
            'verified_at' => $item->verified_at?->toISOString(),
            'updated_at' => $item->updated_at?->toISOString(),
            'deleted_at' => $item->deleted_at?->toISOString(),
            'verifier' => $item->verifier !== null
                ? ['id' => $item->verifier->id, 'name' => $item->verifier->name]
                : null,
        ]);

        return Inertia::render('admin/umkm/index', [
            'umkms' => $umkms,
            'categories' => Umkm::CATEGORIES,
            'verificationStatuses' => $this->verificationStatusOptions(),
            'filters' => [
                'search' => $search,
                'category' => $category,
                'verification_status' => $normalizedVerification,
                'active_status' => $normalizedActive,
                'area_verified' => $normalizedArea,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Umkm::class);

        return Inertia::render('admin/umkm/create', [
            'categories' => Umkm::CATEGORIES,
            'discoverySources' => $this->discoverySourceOptions(),
            'verificationStatuses' => $this->verificationStatusOptions(),
        ]);
    }

    public function store(StoreUmkmRequest $request): RedirectResponse
    {
        Gate::authorize('create', Umkm::class);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $targetStatus = UmkmVerificationStatus::tryFrom((string) ($validated['verification_status'] ?? ''))
            ?? UmkmVerificationStatus::Candidate;

        $umkm = new Umkm([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'category' => $validated['category'],
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'] ?? null,
            'google_maps_url' => $validated['google_maps_url'] ?? null,
            'image_attribution' => $validated['image_attribution'] ?? null,
            'image_source_url' => $validated['image_source_url'] ?? null,
            'is_image_illustration' => (bool) ($validated['is_image_illustration'] ?? false),
            'source_contact' => $validated['source_contact'] ?? null,
            'public_contact' => $validated['public_contact'] ?? null,
            'social_url' => $validated['social_url'] ?? null,
            'is_contact_public' => (bool) ($validated['is_contact_public'] ?? false),
            'discovery_source' => $validated['discovery_source'],
            'source_url' => $validated['source_url'] ?? null,
            'source_checked_at' => $validated['source_checked_at'] ?? null,
            'confirmation_note' => $validated['confirmation_note'] ?? null,
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        $umkm->village_area_verified = (bool) ($validated['village_area_verified'] ?? false);
        $umkm->is_active = $targetStatus === UmkmVerificationStatus::Verified
            ? (bool) ($validated['is_active'] ?? false)
            : false;
        $umkm->verification_status = $targetStatus;
        $umkm->created_by = $request->user()?->id;
        $umkm->updated_by = $request->user()?->id;

        if ($targetStatus === UmkmVerificationStatus::Verified) {
            $umkm->verified_by = $request->user()?->id;
            $umkm->verified_at = now();
        } else {
            $umkm->verified_by = null;
            $umkm->verified_at = null;
        }

        $umkm = $this->persistUmkm(
            umkm: $umkm,
            imageFile: $request->file('image'),
            removeImage: false,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data UMKM berhasil ditambahkan.',
        ]);

        return to_route('admin.umkm.show', $umkm);
    }

    public function show(Umkm $umkm): Response
    {
        Gate::authorize('view', $umkm);

        $umkm->loadMissing(['creator:id,name', 'updater:id,name', 'verifier:id,name']);

        return Inertia::render('admin/umkm/show', [
            'umkm' => $this->serializeDetailedUmkm($umkm),
            'verificationStatuses' => $this->verificationStatusOptions(),
            'discoverySources' => $this->discoverySourceOptions(),
        ]);
    }

    public function edit(Umkm $umkm): Response
    {
        Gate::authorize('update', $umkm);

        $umkm->loadMissing(['creator:id,name', 'updater:id,name', 'verifier:id,name']);

        return Inertia::render('admin/umkm/edit', [
            'umkm' => $this->serializeDetailedUmkm($umkm),
            'categories' => Umkm::CATEGORIES,
            'discoverySources' => $this->discoverySourceOptions(),
            'verificationStatuses' => $this->verificationStatusOptions(),
        ]);
    }

    public function update(UpdateUmkmRequest $request, Umkm $umkm): RedirectResponse
    {
        Gate::authorize('update', $umkm);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $wasVerified = $umkm->verification_status === UmkmVerificationStatus::Verified;
        $targetStatus = array_key_exists('verification_status', $validated)
            ? (UmkmVerificationStatus::tryFrom((string) $validated['verification_status']) ?? $umkm->verification_status)
            : $umkm->verification_status;

        $umkm->fill([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'category' => $validated['category'],
            'short_description' => $validated['short_description'] ?? null,
            'description' => $validated['description'] ?? null,
            'address' => $validated['address'] ?? null,
            'google_maps_url' => $validated['google_maps_url'] ?? null,
            'image_attribution' => $validated['image_attribution'] ?? null,
            'image_source_url' => $validated['image_source_url'] ?? null,
            'is_image_illustration' => array_key_exists('is_image_illustration', $validated)
                ? (bool) $validated['is_image_illustration']
                : (bool) $umkm->is_image_illustration,
            'source_contact' => $validated['source_contact'] ?? null,
            'public_contact' => $validated['public_contact'] ?? null,
            'social_url' => $validated['social_url'] ?? null,
            'is_contact_public' => array_key_exists('is_contact_public', $validated)
                ? (bool) $validated['is_contact_public']
                : (bool) $umkm->is_contact_public,
            'discovery_source' => $validated['discovery_source'],
            'source_url' => $validated['source_url'] ?? null,
            'source_checked_at' => $validated['source_checked_at'] ?? null,
            'confirmation_note' => $validated['confirmation_note'] ?? null,
            'is_featured' => array_key_exists('is_featured', $validated)
                ? (bool) $validated['is_featured']
                : (bool) $umkm->is_featured,
            'sort_order' => array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
                ? (int) $validated['sort_order']
                : (int) $umkm->sort_order,
        ]);

        if (array_key_exists('village_area_verified', $validated)) {
            $umkm->village_area_verified = (bool) $validated['village_area_verified'];
        }

        if ($targetStatus !== UmkmVerificationStatus::Verified) {
            $umkm->is_active = false;
        } elseif (array_key_exists('is_active', $validated)) {
            $umkm->is_active = (bool) $validated['is_active'];
        }

        $umkm->verification_status = $targetStatus;
        $umkm->updated_by = $request->user()?->id;

        if ($targetStatus === UmkmVerificationStatus::Verified) {
            if (! $wasVerified) {
                $umkm->verified_by = $request->user()?->id;
                $umkm->verified_at = now();
            }
        } else {
            $umkm->verified_by = null;
            $umkm->verified_at = null;
        }

        $umkm = $this->persistUmkm(
            umkm: $umkm,
            imageFile: $request->file('image'),
            removeImage: $request->boolean('remove_image'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data UMKM berhasil diperbarui.',
        ]);

        return to_route('admin.umkm.show', $umkm);
    }

    public function verify(VerifyUmkmRequest $request, Umkm $umkm): RedirectResponse
    {
        Gate::authorize('verify', $umkm);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        if (array_key_exists('confirmation_note', $validated) && is_string($validated['confirmation_note'])) {
            $umkm->confirmation_note = $validated['confirmation_note'];
        }

        $activate = array_key_exists('activate', $validated)
            ? (bool) $validated['activate']
            : true;

        $umkm->markAsVerified($request->user(), $activate);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'UMKM berhasil ditandai terverifikasi resmi.',
        ]);

        return redirect()->back(fallback: route('admin.umkm.show', $umkm));
    }

    public function unverify(Request $request, Umkm $umkm): RedirectResponse
    {
        Gate::authorize('verify', $umkm);

        /** @var array{confirmation_note?: string|null} $validated */
        $validated = $request->validate(
            [
                'confirmation_note' => ['nullable', 'string', 'max:2000'],
            ],
            [
                'confirmation_note.max' => 'Alasan pembatalan verifikasi maksimal 2000 karakter.',
            ],
        );

        $reason = is_string($validated['confirmation_note'] ?? null)
            ? trim($validated['confirmation_note'])
            : '';
        $note = $reason !== '' ? $reason : $umkm->confirmation_note;

        $umkm->markAsPendingConfirmation($request->user(), $note);

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Verifikasi UMKM dibatalkan dan dikembalikan ke status menunggu konfirmasi.',
        ]);

        return redirect()->back(fallback: route('admin.umkm.show', $umkm));
    }

    public function updateStatus(UpdateUmkmStatusRequest $request, Umkm $umkm): RedirectResponse
    {
        Gate::authorize('verify', $umkm);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $targetStatus = UmkmVerificationStatus::from((string) $validated['verification_status']);
        $note = array_key_exists('confirmation_note', $validated) && is_string($validated['confirmation_note'])
            ? $validated['confirmation_note']
            : $umkm->confirmation_note;

        match ($targetStatus) {
            UmkmVerificationStatus::Verified => $umkm->forceFill([
                'confirmation_note' => $note,
            ])->markAsVerified(
                $request->user(),
                array_key_exists('activate', $validated) ? (bool) $validated['activate'] : (bool) $umkm->is_active,
            ),
            UmkmVerificationStatus::PendingConfirmation => $umkm->markAsPendingConfirmation($request->user(), $note),
            UmkmVerificationStatus::InactiveOrInvalid => $umkm->markAsInactiveOrInvalid($request->user(), $note),
            UmkmVerificationStatus::Candidate => $this->markAsCandidate($umkm, $request->user()?->id, $note),
        };

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Status verifikasi UMKM berhasil diperbarui menjadi '.$targetStatus->label().'.',
        ]);

        return redirect()->back(fallback: route('admin.umkm.show', $umkm));
    }

    public function toggleActive(Request $request, Umkm $umkm): RedirectResponse
    {
        Gate::authorize('update', $umkm);

        $nextActiveState = ! $umkm->is_active;

        if ($nextActiveState && (! $umkm->isVerified() || ! $umkm->village_area_verified)) {
            $message = 'UMKM hanya dapat diaktifkan setelah berstatus Terverifikasi Resmi dan lokasi Desa Pepe dikonfirmasi.';

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => $message,
            ]);

            return redirect()
                ->back(fallback: route('admin.umkm.index'))
                ->withErrors(['is_active' => $message]);
        }

        $umkm->is_active = $nextActiveState;
        $umkm->updated_by = $request->user()?->id;
        $umkm->save();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $umkm->is_active
                ? 'Status aktif UMKM dinyalakan.'
                : 'UMKM dinonaktifkan.',
        ]);

        return redirect()->back(fallback: route('admin.umkm.index'));
    }

    public function destroy(Request $request, Umkm $umkm): RedirectResponse
    {
        Gate::authorize('delete', $umkm);

        $umkm->is_active = false;
        $umkm->updated_by = $request->user()?->id;
        $umkm->save();
        $umkm->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data UMKM dipindahkan ke arsip terhapus.',
        ]);

        return to_route('admin.umkm.index');
    }

    public function restore(Request $request, Umkm $umkm): RedirectResponse
    {
        Gate::authorize('restore', $umkm);

        $wasVerified = $umkm->isVerified();
        $umkm->applySafePostRestoreState($request->user());

        if ($umkm->trashed()) {
            $umkm->restore();
        } else {
            $umkm->save();
        }

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => $wasVerified
                ? 'Data UMKM dipulihkan dalam status non-aktif dan menunggu verifikasi ulang sebelum penayangan publik.'
                : 'Data UMKM berhasil dipulihkan dari arsip dalam status non-aktif.',
        ]);

        return redirect()->back(fallback: route('admin.umkm.index'));
    }

    private function markAsCandidate(Umkm $umkm, ?int $actorId, ?string $note): void
    {
        $umkm->verification_status = UmkmVerificationStatus::Candidate;
        $umkm->is_active = false;
        $umkm->verified_by = null;
        $umkm->verified_at = null;
        $umkm->updated_by = $actorId;
        $umkm->confirmation_note = $note;
        $umkm->save();
    }

    private function persistUmkm(
        Umkm $umkm,
        ?UploadedFile $imageFile,
        bool $removeImage,
    ): Umkm {
        $oldImagePath = $umkm->exists ? $umkm->getOriginal('image_path') : null;
        $uploadedPath = $imageFile !== null
            ? $this->imageStorage->store($imageFile, 'portal/umkm')
            : null;

        $targetImagePath = match (true) {
            $uploadedPath !== null => $uploadedPath,
            $removeImage => null,
            default => is_string($oldImagePath) ? $oldImagePath : $umkm->image_path,
        };

        try {
            $saved = DB::transaction(static function () use ($umkm, $targetImagePath): Umkm {
                $umkm->image_path = $targetImagePath;

                if ($targetImagePath === null) {
                    $umkm->image_attribution = null;
                    $umkm->image_source_url = null;
                    $umkm->is_image_illustration = false;
                }

                $umkm->save();

                return $umkm;
            });
        } catch (Throwable $exception) {
            if ($uploadedPath !== null) {
                $this->imageStorage->delete($uploadedPath);
            }

            throw $exception;
        }

        if (is_string($oldImagePath) && $oldImagePath !== '' && $oldImagePath !== $targetImagePath) {
            $this->deleteImageIfUnreferenced($oldImagePath, $saved->id);
        }

        return $saved;
    }

    private function deleteImageIfUnreferenced(?string $path, int $excludeUmkmId): void
    {
        if (! is_string($path) || trim($path) === '') {
            return;
        }

        $usedByOtherUmkm = Umkm::withTrashed()
            ->where('id', '!=', $excludeUmkmId)
            ->where('image_path', $path)
            ->exists();

        $usedByNews = News::withTrashed()
            ->where('image_path', $path)
            ->exists();

        $usedByActivity = VillageActivity::withTrashed()
            ->where('image_path', $path)
            ->exists();

        if (! $usedByOtherUmkm && ! $usedByNews && ! $usedByActivity) {
            $this->imageStorage->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeDetailedUmkm(Umkm $umkm): array
    {
        return [
            'id' => $umkm->id,
            'name' => $umkm->name,
            'slug' => $umkm->slug,
            'category' => $umkm->category,
            'short_description' => $umkm->short_description,
            'description' => $umkm->description,
            'address' => $umkm->address,
            'google_maps_url' => $umkm->google_maps_url,
            'image_url' => $this->imageStorage->url($umkm->image_path),
            'image_attribution' => $umkm->image_attribution,
            'image_source_url' => $umkm->image_source_url,
            'is_image_illustration' => (bool) $umkm->is_image_illustration,
            'source_contact' => $umkm->source_contact,
            'public_contact' => $umkm->public_contact,
            'social_url' => $umkm->social_url,
            'is_contact_public' => (bool) $umkm->is_contact_public,
            'discovery_source' => $umkm->discovery_source,
            'source_url' => $umkm->source_url,
            'verification_status' => $umkm->verification_status->value,
            'verification_label' => $umkm->verification_status->label(),
            'village_area_verified' => (bool) $umkm->village_area_verified,
            'has_complete_data' => $umkm->hasCompleteData(),
            'confirmation_note' => $umkm->confirmation_note,
            'source_checked_at' => $umkm->source_checked_at?->format('Y-m-d'),
            'is_active' => (bool) $umkm->is_active,
            'is_featured' => (bool) $umkm->is_featured,
            'sort_order' => (int) $umkm->sort_order,
            'verified_at' => $umkm->verified_at?->toISOString(),
            'created_at' => $umkm->created_at?->toISOString(),
            'updated_at' => $umkm->updated_at?->toISOString(),
            'deleted_at' => $umkm->deleted_at?->toISOString(),
            'creator' => $umkm->creator !== null
                ? ['id' => $umkm->creator->id, 'name' => $umkm->creator->name]
                : null,
            'updater' => $umkm->updater !== null
                ? ['id' => $umkm->updater->id, 'name' => $umkm->updater->name]
                : null,
            'verifier' => $umkm->verifier !== null
                ? ['id' => $umkm->verifier->id, 'name' => $umkm->verifier->name]
                : null,
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function verificationStatusOptions(): array
    {
        return array_map(
            static fn (UmkmVerificationStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ],
            UmkmVerificationStatus::cases(),
        );
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function discoverySourceOptions(): array
    {
        return [
            ['value' => Umkm::DISCOVERY_GOOGLE_MAPS, 'label' => 'Google Maps'],
            ['value' => Umkm::DISCOVERY_PUBLIC_WEB_INDEX, 'label' => 'Indeks Web / Direktori Publik'],
            ['value' => Umkm::DISCOVERY_ACADEMIC_PUBLICATION, 'label' => 'Jurnal / Publikasi Akademik'],
            ['value' => Umkm::DISCOVERY_VILLAGE_GOVERNMENT, 'label' => 'Pendataan Pemerintah Desa'],
            ['value' => Umkm::DISCOVERY_MANUAL_ADMIN, 'label' => 'Input Langsung Admin'],
        ];
    }

    private function escapeLikePattern(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }
}
