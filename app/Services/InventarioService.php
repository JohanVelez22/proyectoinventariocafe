<?php

namespace App\Services;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Único punto por donde cambia el stock. Cada cambio queda en el kardex con el saldo resultante
 * y el costo promedio ponderado. Debe llamarse dentro de una transacción.
 */
class InventarioService
{
    public function entrada(Producto $producto, float $cantidad, float $costoUnitario, string $tipo, ?Model $ref = null, ?string $detalle = null): MovimientoInventario
    {
        $producto = Producto::query()->lockForUpdate()->findOrFail($producto->id);

        $stockAnterior = max(0, (float) $producto->stock);
        $valorAnterior = $stockAnterior * (float) $producto->costo_promedio;
        $nuevoStock = (float) $producto->stock + $cantidad;

        // Promedio ponderado solo cuando entra mercancía con costo (no en devoluciones a costo promedio)
        if ($costoUnitario > 0 && $nuevoStock > 0) {
            $producto->costo_promedio = round(($valorAnterior + $cantidad * $costoUnitario) / ($stockAnterior + $cantidad), 2);
        }
        $producto->stock = $nuevoStock;
        $producto->save();

        return $this->registrar($producto, $tipo, $cantidad, $costoUnitario ?: $producto->costo_promedio, $ref, $detalle);
    }

    public function salida(Producto $producto, float $cantidad, string $tipo, ?Model $ref = null, ?string $detalle = null, bool $permitirNegativo = false): MovimientoInventario
    {
        $producto = Producto::query()->lockForUpdate()->findOrFail($producto->id);

        if (! $producto->es_servicio && ! $permitirNegativo && (float) $producto->stock < $cantidad) {
            throw ValidationException::withMessages([
                'stock' => "Stock insuficiente de {$producto->codigo} — {$producto->descripcion}: hay ".
                    rtrim(rtrim(number_format($producto->stock, 2, ',', '.'), '0'), ',')." y se piden {$cantidad}.",
            ]);
        }

        if (! $producto->es_servicio) {
            $producto->stock = (float) $producto->stock - $cantidad;
            $producto->save();
        }

        return $this->registrar($producto, $tipo, -$cantidad, $producto->costo_promedio, $ref, $detalle);
    }

    private function registrar(Producto $p, string $tipo, float $cantidad, float $costo, ?Model $ref, ?string $detalle): MovimientoInventario
    {
        return MovimientoInventario::create([
            'producto_id' => $p->id,
            'tipo' => $tipo,
            'cantidad' => $cantidad,
            'costo_unitario' => $costo,
            'saldo' => $p->stock,
            'costo_promedio' => $p->costo_promedio,
            'referencia_type' => $ref?->getMorphClass(),
            'referencia_id' => $ref?->getKey(),
            'detalle' => $detalle,
            'user_id' => auth()->id(),
        ]);
    }
}
