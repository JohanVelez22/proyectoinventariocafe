<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\ListaPrecio;
use App\Models\Producto;

/**
 * Precio de un producto para una lista (usuario final, cliente, técnico, distribuidor).
 *
 * 1. Si el producto tiene precio manual para esa lista, ese manda.
 * 2. Si no: precio público × (1 + ajuste de la lista), redondeado.
 * 3. Nunca por debajo del costo + margen mínimo de la lista.
 * 4. Nunca por encima del precio máximo del producto (si está definido).
 */
class PrecioService
{
    public function precio(Producto $producto, ListaPrecio $lista): float
    {
        $manual = $producto->relationLoaded('precios')
            ? $producto->precios->firstWhere('lista_precio_id', $lista->id)
            : $producto->precios()->where('lista_precio_id', $lista->id)->first();
        if ($manual) {
            return (float) $manual->precio;
        }

        return $this->calcular(
            (float) $producto->precio_publico,
            (float) ($producto->costo_promedio ?: $producto->ultimo_costo),
            $lista->ajuste_pct,
            $lista->margen_minimo_pct,
            $producto->precio_maximo ? (float) $producto->precio_maximo : null,
        );
    }

    public function calcular(float $publico, float $costo, float $ajustePct, float $margenMinimoPct, ?float $maximo = null): float
    {
        $precio = $publico * (1 + $ajustePct / 100);
        $piso = $costo * (1 + $margenMinimoPct / 100);
        $precio = max($precio, $piso);
        if ($maximo && $maximo > 0) {
            $precio = min($precio, max($maximo, $piso));
        }

        return self::redondear($precio);
    }

    /** Redondea hacia arriba al múltiplo configurado (100 por defecto): 8.628 → 8.700. */
    public static function redondear(float $valor): float
    {
        $m = max(1, (int) Configuracion::num('redondeo'));

        return (float) (ceil(round($valor, 2) / $m) * $m);
    }
}
