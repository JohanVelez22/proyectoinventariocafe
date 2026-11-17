<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un formulario se procesa una sola vez (como en control-mantenimiento).
 *
 * El navegador agrega a cada formulario un token `_idem` (resources/js/app.js). Si llega otra vez el mismo
 * token —doble clic, red lenta que reintenta, botón Atrás y reenviar— no se ejecuta nada: así una venta,
 * un abono o un pago de caja no quedan duplicados aunque el bloqueo del botón falle.
 * Si el primer envío termina con error (validación o regla de negocio), el token se libera para corregir y reenviar.
 */
class EnvioUnico
{
    private const SEGUNDOS = 600;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->input('_idem');
        if ($request->isMethodSafe() || ! is_string($token) || ! preg_match('/^[A-Za-z0-9-]{16,64}$/', $token)) {
            return $next($request);
        }

        $clave = 'envio:'.($request->user()?->getAuthIdentifier() ?? $request->session()->getId()).':'.$token;
        if (! Cache::add($clave, 1, self::SEGUNDOS)) {
            $mensaje = 'Este formulario ya se había enviado: se ignoró el envío repetido para no duplicar la operación.';

            return $request->expectsJson()
                ? response()->json(['message' => $mensaje], 409)
                : back()->with('aviso', $mensaje);
        }

        try {
            $respuesta = $next($request);
        } catch (\Throwable $e) {
            Cache::forget($clave);
            throw $e;
        }

        $conErrores = $respuesta->getStatusCode() >= 400
            || ($request->hasSession() && $request->session()->has('errors'));
        if ($conErrores) {
            Cache::forget($clave);
        }

        return $respuesta;
    }
}
