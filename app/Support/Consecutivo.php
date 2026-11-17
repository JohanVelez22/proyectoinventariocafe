<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Consecutivos sin huecos ni duplicados (V-01 … V-10 … V-100: mínimo dos dígitos). Llamar dentro de una transacción. */
class Consecutivo
{
    public const PREFIJOS = ['venta' => 'V', 'orden' => 'OS', 'importacion' => 'IMP', 'compra' => 'C'];

    public static function siguiente(string $tipo): string
    {
        $prefijo = self::PREFIJOS[$tipo];
        $fila = DB::table('consecutivos')->where('tipo', $tipo)->lockForUpdate()->first();
        if (! $fila) {
            DB::table('consecutivos')->insert(['tipo' => $tipo, 'prefijo' => $prefijo, 'ultimo' => 0]);
            $ultimo = 0;
        } else {
            $ultimo = (int) $fila->ultimo;
        }
        $nuevo = $ultimo + 1;
        DB::table('consecutivos')->where('tipo', $tipo)->update(['ultimo' => $nuevo]);

        return sprintf('%s-%02d', $prefijo, $nuevo);
    }

    /** Código corto para que el cliente consulte su orden (sin 0/O/1/I para evitar confusiones). */
    public static function codigoConsulta(): string
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $codigo = '';
            for ($i = 0; $i < 8; $i++) {
                $codigo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
            }
        } while (DB::table('ordenes_servicio')->where('codigo_consulta', $codigo)->exists());

        return $codigo;
    }
}
