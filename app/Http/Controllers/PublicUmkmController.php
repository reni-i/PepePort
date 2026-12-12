<?php

namespace App\Http\Controllers;

use App\Services\Portal\PublicUmkmProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicUmkmController extends Controller
{
    public function index(Request $request, PublicUmkmProvider $publicUmkmProvider): Response|RedirectResponse
    {
        $search = $request->string('search')->toString();
        $category = $request->string('category')->toString();
        $page = max(1, (int) $request->integer('page', 1));

        $props = $publicUmkmProvider->getCatalogProps($search, $category, $page);

        if ($props['umkms']['current_page'] > $props['umkms']['last_page']) {
            $redirectQuery = array_filter([
                'search' => $props['filters']['search'] !== '' ? $props['filters']['search'] : null,
                'category' => $props['filters']['category'] !== 'all' ? $props['filters']['category'] : null,
                'page' => $props['umkms']['last_page'] > 1 ? $props['umkms']['last_page'] : null,
            ], static fn (mixed $value): bool => $value !== null);

            return to_route('umkm.index', $redirectQuery);
        }

        return Inertia::render('public/umkm/index', $props);
    }

    public function show(string $slug, PublicUmkmProvider $publicUmkmProvider): Response
    {
        $detail = $publicUmkmProvider->getDetailProps($slug);

        if ($detail === null) {
            abort(404);
        }

        return Inertia::render('public/umkm/show', $detail);
    }
}
