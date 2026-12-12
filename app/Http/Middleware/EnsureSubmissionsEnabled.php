<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSubmissionsEnabled
{
    /**
     * Tolak akses ke route pengajuan layanan digital saat feature flag nonaktif.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) config('portal.submissions_enabled', false)) {
            abort(404);
        }

        return $next($request);
    }
}
