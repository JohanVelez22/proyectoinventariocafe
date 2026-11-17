<?php

namespace App\Support;

use App\Models\Configuracion;

/** Números de teléfono: enlace de llamada y de WhatsApp (Colombia por defecto). */
class Telefono
{
    /**
     * Número en formato internacional sin "+" para wa.me, o null si no puede tener WhatsApp (fijo, incompleto).
     *   "321 855 5580" → 573218555580 · "+57 321 855 5580" → 573218555580 · "+39 02 9253205" → 39029253205 · "601 000 0000" → null
     */
    public static function whatsapp(?string $numero): ?string
    {
        $numero = trim((string) $numero);
        $digitos = preg_replace('/\D/', '', $numero);
        if ($digitos === '') {
            return null;
        }
        if (str_starts_with($numero, '+') || str_starts_with($numero, '00')) {
            $digitos = ltrim($digitos, '0');
            // Colombia con prefijo: solo celulares (3xx); los fijos (60x) no tienen WhatsApp
            if (str_starts_with($digitos, '57')) {
                return preg_match('/^573\d{9}$/', $digitos) ? $digitos : null;
            }

            return strlen($digitos) >= 8 && strlen($digitos) <= 15 ? $digitos : null;
        }
        if (preg_match('/^3\d{9}$/', $digitos)) {
            return '57'.$digitos;
        }
        if (preg_match('/^573\d{9}$/', $digitos)) {
            return $digitos;
        }

        return null;
    }

    /** Nombre de la empresa para los mensajes, sin el punto final (evita "S.A.S.." al cerrar la frase). */
    public static function empresa(): string
    {
        return rtrim((string) Configuracion::valor('empresa_nombre'), '. ');
    }

    public static function enlaceWhatsapp(?string $numero, ?string $mensaje = null): ?string
    {
        $wa = self::whatsapp($numero);

        return $wa ? "https://wa.me/$wa".($mensaje ? '?text='.rawurlencode($mensaje) : '') : null;
    }

    public static function enlaceLlamada(?string $numero): ?string
    {
        $limpio = preg_replace('/[^\d+]/', '', (string) $numero);

        return strlen(preg_replace('/\D/', '', $limpio)) >= 7 ? "tel:$limpio" : null;
    }
}
