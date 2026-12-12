<?php

namespace App\Http\Controllers;

use App\Services\Portal\PublicNewsProvider;
use Inertia\Inertia;
use Inertia\Response;

class PublicNewsController extends Controller
{
    public function index(PublicNewsProvider $publicNewsProvider): Response
    {
        return Inertia::render('public/berita/index', $publicNewsProvider->getIndexProps());
    }

    public function show(string $slug, PublicNewsProvider $publicNewsProvider): Response
    {
        $detail = $publicNewsProvider->getDetailProps($slug);

        if ($detail === null) {
            abort(404);
        }

        return Inertia::render('public/berita/show', $detail);
    }
}
