<?php

namespace App\Http\Controllers;

use App\Services\Portal\PublicActivityProvider;
use App\Services\Portal\PublicNewsProvider;
use App\Services\Portal\PublicUmkmProvider;
use App\Services\Portal\PublicVillageProfileService;
use Inertia\Inertia;
use Inertia\Response;

class PublicPortalController extends Controller
{
    public function home(
        PublicVillageProfileService $publicProfileService,
        PublicUmkmProvider $publicUmkmProvider,
        PublicNewsProvider $publicNewsProvider,
        PublicActivityProvider $publicActivityProvider,
    ): Response {
        return Inertia::render('welcome', [
            'homeProfile' => $publicProfileService->getHomeProps(),
            'homeUmkms' => $publicUmkmProvider->getHomePreviewProps(),
            'homeNews' => $publicNewsProvider->getHomePreviewProps(),
            'homeActivities' => $publicActivityProvider->getHomePreviewProps(),
        ]);
    }

    public function villageProfile(PublicVillageProfileService $publicProfileService): Response
    {
        return Inertia::render('profil-desa', $publicProfileService->getVillageProfileProps());
    }
}
