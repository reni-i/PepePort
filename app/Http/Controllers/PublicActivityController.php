<?php

namespace App\Http\Controllers;

use App\Services\Portal\PublicActivityProvider;
use Inertia\Inertia;
use Inertia\Response;

class PublicActivityController extends Controller
{
    public function index(PublicActivityProvider $publicActivityProvider): Response
    {
        return Inertia::render('public/kegiatan/index', $publicActivityProvider->getIndexProps());
    }

    public function show(string $slug, PublicActivityProvider $publicActivityProvider): Response
    {
        $detail = $publicActivityProvider->getDetailProps($slug);

        if ($detail === null) {
            abort(404);
        }

        return Inertia::render('public/kegiatan/show', $detail);
    }
}
