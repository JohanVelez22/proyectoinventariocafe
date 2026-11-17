<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * En la demo pública nadie puede tocar el servidor ni dejar a los demás sin acceso:
 * se bloquea actualizar desde GitHub, restaurar o borrar respaldos y modificar las cuentas de prueba.
 */
class ModoDemo
{
    private const BLOQUEADAS = ['sistema.buscar', 'sistema.actualizar', 'respaldos.restaurar', 'respaldos.eliminar'];

    public function handle(Request $request, Closure $next)
    {
        if (! config('ricambio.demo')) {
            return $next($request);
        }

        $ruta = $request->route()?->getName();
        $bloqueada = in_array($ruta, self::BLOQUEADAS, true);

        if ($ruta === 'usuarios.update') {
            $usuario = $request->route('usuario');
            $email = $usuario instanceof User ? $usuario->email : User::find($usuario)?->email;
            $bloqueada = in_array($email, array_column(config('ricambio.demo_cuentas'), 1), true);
        }

        if ($bloqueada) {
            $mensaje = 'Esta acción no está disponible en la versión de demostración.';

            return $request->expectsJson()
                ? response()->json(['message' => $mensaje], 403)
                : back()->withErrors(['demo' => $mensaje]);
        }

        return $next($request);
    }
}
