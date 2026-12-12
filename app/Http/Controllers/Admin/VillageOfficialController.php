<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVillageOfficialRequest;
use App\Http\Requests\Admin\UpdateVillageOfficialRequest;
use App\Models\VillageOfficial;
use App\Services\Portal\VillageProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class VillageOfficialController extends Controller
{
    public function store(
        StoreVillageOfficialRequest $request,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('create', VillageOfficial::class);
        $profile = $profileService->resolveSingleton();

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $profileService->saveOfficial(
            profile: $profile,
            official: null,
            attributes: [
                'name' => $validated['name'] ?? null,
                'role_title' => $validated['role_title'],
                'category' => $validated['category'],
                'scope' => $validated['scope'] ?? null,
                'sort_order' => (int) ($validated['sort_order'] ?? 0),
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ],
            photoFile: $request->file('photo'),
            removePhoto: false,
            actorId: $request->user()?->id,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data perangkat desa berhasil ditambahkan.',
        ]);

        return to_route('admin.portal-settings.edit');
    }

    public function update(
        UpdateVillageOfficialRequest $request,
        VillageOfficial $official,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('update', $official);
        $profile = $profileService->resolveSingleton();
        $profileService->assertBelongsToProfile($profile, $official);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $profileService->saveOfficial(
            profile: $profile,
            official: $official,
            attributes: [
                'name' => $validated['name'] ?? null,
                'role_title' => $validated['role_title'],
                'category' => $validated['category'],
                'scope' => $validated['scope'] ?? null,
                'sort_order' => array_key_exists('sort_order', $validated) && $validated['sort_order'] !== null
                    ? (int) $validated['sort_order']
                    : (int) $official->sort_order,
                'is_active' => array_key_exists('is_active', $validated)
                    ? (bool) $validated['is_active']
                    : (bool) $official->is_active,
            ],
            photoFile: $request->file('photo'),
            removePhoto: $request->boolean('remove_photo'),
            actorId: $request->user()?->id,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data perangkat desa berhasil diperbarui.',
        ]);

        return to_route('admin.portal-settings.edit');
    }

    public function verify(
        Request $request,
        VillageOfficial $official,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('verify', $official);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $official);
        $profileService->setVerification($official, true, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data perangkat desa ditandai terverifikasi resmi.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }

    public function unverify(
        Request $request,
        VillageOfficial $official,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('verify', $official);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $official);
        $profileService->setVerification($official, false, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Verifikasi perangkat desa dibatalkan.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }

    public function toggleActive(
        Request $request,
        VillageOfficial $official,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('update', $official);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $official);
        $profileService->toggleActive($official, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $official->is_active
                ? 'Perangkat desa diaktifkan.'
                : 'Perangkat desa dinonaktifkan.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }

    public function destroy(
        Request $request,
        VillageOfficial $official,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('delete', $official);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $official);
        $profileService->softDelete($official, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data perangkat desa dipindahkan ke arsip terhapus.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }

    public function restore(
        Request $request,
        VillageOfficial $official,
        VillageProfileService $profileService,
    ): RedirectResponse {
        Gate::authorize('restore', $official);
        $profileService->assertBelongsToProfile($profileService->resolveSingleton(), $official);
        $profileService->restore($official, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Data perangkat desa dipulihkan dalam status nonaktif dan belum terverifikasi. Aktifkan serta verifikasi ulang sebelum dipublikasikan.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }
}
