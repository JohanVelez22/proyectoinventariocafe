<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Cabeceras básicas contra clickjacking, MIME sniffing y fuga de referer. */
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        if ($request->user()) {
            // Las pantallas con costos y datos de clientes no se guardan en cachés compartidas
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
