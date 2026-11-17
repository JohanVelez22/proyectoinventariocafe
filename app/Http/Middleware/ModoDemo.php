<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/**
 * En la demo pública nadie puede tocar el servidor ni dejar a los demás sin acceso:
 * se bloquea actualizar desde GitHub, restaurar o borrar respaldos y cambiar el acceso de las cuentas de prueba
 * (correo, contraseña, rol, activa). Fotos y nombres sí se pueden cambiar.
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
            $usuario = $usuario instanceof User ? $usuario : User::find($usuario);
            // En las cuentas de prueba se puede cambiar el nombre y la foto (para probar todo),
            // pero no lo que deja a los demás sin acceso: correo, contraseña, rol o desactivarla.
            $bloqueada = $usuario && in_array($usuario->email, array_column(config('ricambio.demo_cuentas'), 1), true) && (
                $request->input('email') !== $usuario->email
                || filled($request->input('password'))
                || $request->input('rol') !== $usuario->rol
                || ! $request->boolean('activo', true));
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
