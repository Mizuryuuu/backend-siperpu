<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menganggap setiap request ke /api meminta JSON, walaupun klien (misalnya
 * Postman) tidak mengirim header "Accept: application/json".
 *
 * Tanpa ini, request yang belum login dijawab 500 karena Laravel mencoba
 * mengarahkan ke halaman login yang tidak ada di API ini.
 */
class PaksaJson
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
