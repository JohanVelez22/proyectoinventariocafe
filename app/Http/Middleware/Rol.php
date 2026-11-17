<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Uso: ->middleware('rol:vendedor,tecnico'). El administrador siempre pasa. */
class Rol
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user || ($user->activo ?? true) === false) {
            Auth::logout();

            return redirect()->route('login');
        }
        abort_unless($user->tieneRol(...$roles), 403, 'Su rol no tiene acceso a esta sección.');

        return $next($request);
    }
}
