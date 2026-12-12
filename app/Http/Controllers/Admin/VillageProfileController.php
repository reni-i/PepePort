<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PotentialActivityStatus;
use App\Enums\PotentialSourceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateVillageProfileRequest;
use App\Models\VillageOfficial;
use App\Models\VillagePotential;
use App\Services\Media\PublicImageStorage;
use App\Services\Portal\VillageProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class VillageProfileController extends Controller
{
    public function edit(
        VillageProfileService $profileService,
        PublicImageStorage $imageStorage,
    ): Response {
        $profile = $profileService->resolveSingleton();
        Gate::authorize('view', $profile);

        $profile->loadMissing(['verifier:id,name', 'updater:id,name']);

        $officials = VillageOfficial::withTrashed()
            ->where('village_profile_id', $profile->id)
            ->with(['verifier:id,name'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (VillageOfficial $item): array => [
                'id' => $item->id,
                'name' => $item->name,
                'role_title' => $item->role_title,
                'category' => $item->category,
                'scope' => $item->scope,
                'photo_url' => $imageStorage->url($item->photo_path),
                'sort_order' => (int) $item->sort_order,
                'is_active' => (bool) $item->is_active,
                'is_verified' => (bool) $item->is_verified,
                'verified_at' => $item->verified_at?->toISOString(),
                'updated_at' => $item->updated_at?->toISOString(),
                'deleted_at' => $item->deleted_at?->toISOString(),
                'verifier' => $item->verifier !== null
                    ? ['id' => $item->verifier->id, 'name' => $item->verifier->name]
                    : null,
            ])
            ->values()
            ->all();

        $potentials = VillagePotential::withTrashed()
            ->where('village_profile_id', $profile->id)
            ->with(['verifier:id,name'])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(static fn (VillagePotential $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'tag' => $item->tag,
                'description' => $item->description,
                'image_url' => $imageStorage->url($item->image_path),
                'link_url' => $item->link_url,
                'link_label' => $item->link_label,
                'data_year' => $item->data_year,
                'publication_year' => $item->publication_year,
                'source_name' => $item->source_name,
                'source_type' => $item->source_type?->value,
                'source_type_label' => $item->source_type?->label(),
                'source_url' => $item->source_url,
                'activity_status' => $item->activity_status->value,
                'activity_status_label' => $item->activity_status->label(),
                'confirmation_note' => $item->confirmation_note,
                'sort_order' => (int) $item->sort_order,
                'is_active' => (bool) $item->is_active,
                'is_verified' => (bool) $item->is_verified,
                'verified_at' => $item->verified_at?->toISOString(),
                'updated_at' => $item->updated_at?->toISOString(),
                'deleted_at' => $item->deleted_at?->toISOString(),
                'verifier' => $item->verifier !== null
                    ? ['id' => $item->verifier->id, 'name' => $item->verifier->name]
                    : null,
            ])
            ->values()
            ->all();

        return Inertia::render('admin/portal-settings/index', [
            'profile' => [
                'id' => $profile->id,
                'portal_name' => $profile->portal_name,
                'portal_tagline' => $profile->portal_tagline,
                'logo_url' => $imageStorage->url($profile->logo_path),
                'hero_subtitle' => $profile->hero_subtitle,
                'hero_title' => $profile->hero_title,
                'hero_description' => $profile->hero_description,
                'hero_image_url' => $imageStorage->url($profile->hero_image_path),
                'hero_image_caption' => $profile->hero_image_caption,
                'village_name' => $profile->village_name,
                'district_name' => $profile->district_name,
                'regency_name' => $profile->regency_name,
                'province_name' => $profile->province_name,
                'region_code' => $profile->region_code,
                'postal_code' => $profile->postal_code,
                'area_size' => $profile->area_size,
                'population_summary' => $profile->population_summary,
                'territory_divisions' => $profile->territory_divisions,
                'profile_hero_subtitle' => $profile->profile_hero_subtitle,
                'profile_hero_title' => $profile->profile_hero_title,
                'profile_hero_description' => $profile->profile_hero_description,
                'history_title' => $profile->history_title,
                'history_paragraphs' => $profile->history_paragraphs ?? [],
                'history_image_url' => $imageStorage->url($profile->history_image_path),
                'vision_text' => $profile->vision_text,
                'missions' => $profile->missions ?? [],
                'public_facilities' => $profile->public_facilities ?? [],
                'office_address' => $profile->office_address,
                'service_hours' => $profile->service_hours,
                'official_phone' => $profile->official_phone,
                'official_email' => $profile->official_email,
                'official_instagram' => $profile->official_instagram,
                'map_latitude' => $profile->map_latitude,
                'map_longitude' => $profile->map_longitude,
                'is_verified' => (bool) $profile->is_verified,
                'verified_at' => $profile->verified_at?->toISOString(),
                'updated_at' => $profile->updated_at?->toISOString(),
                'verifier' => $profile->verifier !== null
                    ? ['id' => $profile->verifier->id, 'name' => $profile->verifier->name]
                    : null,
                'updater' => $profile->updater !== null
                    ? ['id' => $profile->updater->id, 'name' => $profile->updater->name]
                    : null,
            ],
            'officials' => $officials,
            'potentials' => $potentials,
            'officialCategories' => [
                ['value' => VillageOfficial::CATEGORY_LEADERSHIP, 'label' => 'Unsur Pimpinan'],
                ['value' => VillageOfficial::CATEGORY_SECRETARIAT, 'label' => 'Unsur Sekretariat'],
                ['value' => VillageOfficial::CATEGORY_STAFF, 'label' => 'Perangkat Pelaksana'],
            ],
            'potentialSourceTypes' => array_map(
                static fn (PotentialSourceType $type): array => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ],
                PotentialSourceType::cases(),
            ),
            'potentialActivityStatuses' => array_map(
                static fn (PotentialActivityStatus $status): array => [
                    'value' => $status->value,
                    'label' => $status->label(),
                ],
                PotentialActivityStatus::cases(),
            ),
        ]);
    }

    public function update(
        UpdateVillageProfileRequest $request,
        VillageProfileService $profileService,
    ): RedirectResponse {
        $profile = $profileService->resolveSingleton();
        Gate::authorize('update', $profile);

        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $attributes = [
            'portal_name' => $validated['portal_name'],
            'portal_tagline' => $validated['portal_tagline'],
            'hero_subtitle' => $validated['hero_subtitle'],
            'hero_title' => $validated['hero_title'],
            'hero_description' => $validated['hero_description'],
            'hero_image_caption' => $validated['hero_image_caption'] ?? null,
            'village_name' => $validated['village_name'],
            'district_name' => $validated['district_name'] ?? null,
            'regency_name' => $validated['regency_name'] ?? null,
            'province_name' => $validated['province_name'] ?? null,
            'region_code' => $validated['region_code'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
            'area_size' => $validated['area_size'] ?? null,
            'population_summary' => $validated['population_summary'] ?? null,
            'territory_divisions' => $validated['territory_divisions'] ?? null,
            'profile_hero_subtitle' => $validated['profile_hero_subtitle'] ?? null,
            'profile_hero_title' => $validated['profile_hero_title'] ?? null,
            'profile_hero_description' => $validated['profile_hero_description'] ?? null,
            'history_title' => $validated['history_title'] ?? null,
            'vision_text' => $validated['vision_text'] ?? null,
            'office_address' => $validated['office_address'] ?? null,
            'service_hours' => $validated['service_hours'] ?? null,
            'official_phone' => $validated['official_phone'] ?? null,
            'official_email' => $validated['official_email'] ?? null,
            'official_instagram' => $validated['official_instagram'] ?? null,
            'map_latitude' => $validated['map_latitude'] ?? null,
            'map_longitude' => $validated['map_longitude'] ?? null,
        ];

        if (array_key_exists('history_paragraphs', $validated)) {
            $attributes['history_paragraphs'] = $validated['history_paragraphs'] ?? [];
        }

        if (array_key_exists('missions', $validated)) {
            $attributes['missions'] = $validated['missions'] ?? [];
        }

        if (array_key_exists('public_facilities', $validated)) {
            $attributes['public_facilities'] = $validated['public_facilities'] ?? [];
        }

        $profileService->updateProfile(
            profile: $profile,
            attributes: $attributes,
            logoFile: $request->file('logo'),
            removeLogo: $request->boolean('remove_logo'),
            heroImageFile: $request->file('hero_image'),
            removeHeroImage: $request->boolean('remove_hero_image'),
            historyImageFile: $request->file('history_image'),
            removeHistoryImage: $request->boolean('remove_history_image'),
            actorId: $request->user()?->id,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Pengaturan website dan profil desa berhasil diperbarui.',
        ]);

        return to_route('admin.portal-settings.edit');
    }

    public function verify(
        Request $request,
        VillageProfileService $profileService,
    ): RedirectResponse {
        $profile = $profileService->resolveSingleton();
        Gate::authorize('verify', $profile);

        $profileService->setVerification($profile, true, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Profil desa ditandai terverifikasi resmi.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }

    public function unverify(
        Request $request,
        VillageProfileService $profileService,
    ): RedirectResponse {
        $profile = $profileService->resolveSingleton();
        Gate::authorize('verify', $profile);

        $profileService->setVerification($profile, false, $request->user()?->id);

        Inertia::flash('toast', [
            'type' => 'info',
            'message' => 'Status verifikasi profil desa dikembalikan ke belum terverifikasi.',
        ]);

        return redirect()->back(fallback: route('admin.portal-settings.edit'));
    }
}
