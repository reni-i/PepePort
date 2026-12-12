<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PotentialActivityStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVillagePotentialRequest;
use App\Http\Requests\Admin\UpdateVillagePotentialRequest;
use App\Models\VillagePotential;
use App\Services\Portal\VillageProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class VillagePotentialController extends Controller
{
    public function store(
        StoreVillagePotentialRequest $request,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('create', VillagePotential::class);
        $profile = $profileService->resolveSingleton();

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $profileService->savePotential(
            profile: $profile,
            potential: null,
            attributes: [
                'title' => $validated['title'],
                'tag' => $validated['tag'],
                'description' => $validated['description'],
                'link_url' => $validated['link_url'] ?? null,
                'link_label' => $validated['link_label'] ?? null,
                'data_year' => $validated['data_year'] ?? null,
                'publication_year' => $validated['publication_year'] ?? null,
                'source_name' => $validated['source_name'] ?? null,
                'source_type' => $validated['source_type'] ?? null,
                'source_url' => $validated['source_url'] ?? null,
                'activity_status' => $validated['activity_status'] ?? PotentialActivityStatus::PendingConfirmation->value,
                'confirmation_note' => $validated['confirmation_note'] ?? null,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ],
            imageFile: $request->file('image'),
            removeImage: false,
            actorId: $request->user()?->id,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Potensi desa berhasil ditambahkan.',
        ]);

        return to_route('admin.portal-settings.edit');
    }

    public function update(
        UpdateVillagePotentialRequest $request,
        VillagePotential $potential,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('update', $potential);
        $profile = $profileService->resolveSingleton();
        $profileService->assertBelongsToProfile($profile, $potential);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $profileService->savePotential(
            profile: $profile,
            potential: $potential,
            attributes: [
                'title' => $validated['title'],
                'tag' => $validated['tag'],
                'description' => $validated['description'],
                'link_url' => $validated['link_url'] ?? null,
                'link_label' => $validated['link_label'] ?? null,
                'data_year' => array_key_exists('data_year', $validated)
                    ? $validated['data_year']
                    : $potential->data_year,
                'publication_year' => array_key_exists('publication_year', $validated)
                    ? $validated['publication_year']
                    : $potential->publication_year,
                'source_name' => array_key_exists('source_name', $validated)
                    ? $validated['source_name']
                    : $potential->source_name,
                'source_type' => array_key_exists('source_type', $validated)
                    ? $validated['source_type']
                    : $potential->source_type?->value,
                'source_url' => array_key_exists('source_url', $validated)
                    ? $validated['source_url']
                    : $potential->source_url,
                'activity_status' => array_key_exists('activity_status', $validated) && $validated['activity_status'] !== null
                    ? $validated['activity_status']
                    : $potential->activity_status->value,
                'confirmation_note' => array_key_exists('confirmation_note', $validated)
                    ? $validated['confirmation_note']
                    : $potential->confirmation_note,
                'sort_order' => array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
                    ? (int) $validated['sort_order']
                    : (int) $potential->sort_order,
                'is_active' => array_key_exists('is_active', $validated)
                    ? (bool) $validated['is_active']
                    : (bool) $potential->is_active,
            ],
            imageFile: $request->file('image'),
            removeImage: $request->boolean('remove_image'),
            actorId: $request->user()?->id,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Potensi desa berhasil diperbarui.',
        ]);

        return to_route('admin.portal-settings.edit');
    }

    public function verify(
        Request $request,
        VillagePotential $potential,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('verify', $potential);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $potential);
        $profileService->setVerification($potential, true, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Potensi desa ditandai terverifikasi resmi.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }

    public function unverify(
        Request $request,
        VillagePotential $potential,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('verify', $potential);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $potential);
        $profileService->setVerification($potential, false, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Verifikasi potensi desa dibatalkan.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }

    public function toggleActive(
        Request $request,
        VillagePotential $potential,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('update', $potential);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $potential);
        $profileService->toggleActive($potential, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $potential->is_active
                ? 'Potensi desa diaktifkan.'
                : 'Potensi desa dinonaktifkan.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }

    public function destroy(
        Request $request,
        VillagePotential $potential,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('delete', $potential);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $potential);
        $profileService->softDelete($potential, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Potensi desa dipindahkan ke arsip terhapus.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }

    public function restore(
        Request $request,
        VillagePotential $potential,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('restore', $potential);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $potential);
        $profileService->restore($potential, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Potensi desa dipulihkan dalam status nonaktif dan belum terverifikasi. Aktifkan serta verifikasi ulang sebelum dipublikasikan.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }
}
