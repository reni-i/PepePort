<?php

namespace App\Http\Controllers;

use App\Services\Portal\PublicVillageServiceProvider;
use Inertia\Inertia;
use Inertia\Response;

class PublicServiceController extends Controller
{
    public function index(PublicVillageServiceProvider $publicServiceProvider): Response
    {
        return Inertia::render('public/layanan/index', $publicServiceProvider->getIndexProps());
    }

    public function show(string $slug, PublicVillageServiceProvider $publicServiceProvider): Response
    {
        $detail = $publicServiceProvider->getServiceDetailProps($slug);

        if ($detail === null) {
            abort(404);
        }

        return Inertia::render('public/layanan/show', $detail);
    }
}
