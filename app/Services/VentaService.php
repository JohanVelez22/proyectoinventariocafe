<?php

namespace App\Services;

use App\Models\Cliente;
use App\Models\ListaPrecio;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Venta;
use App\Support\Consecutivo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VentaService
{
    public function __construct(private InventarioService $inventario, private PrecioService $precios) {}

    /**
     * @param  array  $items  [['producto_id'=>, 'cantidad'=>, 'precio_unitario'=>?], ...]
     * @param  array|null  $pago  ['monto'=>, 'metodo'=>, 'referencia'=>?]
     */
    public function crear(Cliente $cliente, array $items, float $descuento = 0, ?array $pago = null, ?string $notas = null, ?ListaPrecio $lista = null): Venta
    {
        $items = array_values(array_filter($items, fn ($i) => ! empty($i['producto_id']) && (float) ($i['cantidad'] ?? 0) > 0));
        if (! $items) {
            throw ValidationException::withMessages(['items' => 'Agregue al menos un producto.']);
        }

        return DB::transaction(function () use ($cliente, $items, $descuento, $pago, $notas, $lista) {
            $lista ??= $cliente->listaPrecio;
            $venta = Venta::create([
                'numero' => Consecutivo::siguiente('venta'),
                'cliente_id' => $cliente->id,
                'lista_precio_id' => $lista->id,
                'fecha' => now()->toDateString(),
                'notas' => $notas,
                'user_id' => auth()->id(),
            ]);

            $subtotal = 0;
            $costo = 0;
            foreach ($items as $i) {
                $producto = Producto::findOrFail($i['producto_id']);
                $cant = (float) $i['cantidad'];
                $precio = isset($i['precio_unitario']) && $i['precio_unitario'] !== '' && $i['precio_unitario'] !== null
                    ? (float) $i['precio_unitario']
                    : $this->precios->precio($producto, $lista);
                $this->validarPiso($producto, $precio, $lista);

                $mov = $this->inventario->salida($producto, $cant, 'salida_venta', $venta, $venta->numero);

                $venta->items()->create([
                    'producto_id' => $producto->id,
                    'descripcion' => $producto->descripcion,
                    'cantidad' => $cant,
                    'precio_unitario' => $precio,
                    'costo_unitario' => $mov->costo_unitario,
                    'total' => round($cant * $precio, 2),
                ]);
                $subtotal += round($cant * $precio, 2);
                $costo += $cant * $mov->costo_unitario;
            }

            $descuento = min(max(0, $descuento), $subtotal);
            $venta->update([
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'total' => $subtotal - $descuento,
                'costo_total' => round($costo, 2),
            ]);

            if ($pago && (float) ($pago['monto'] ?? 0) > 0) {
                $this->registrarPago($venta, (float) $pago['monto'], $pago['metodo'] ?? 'efectivo', $pago['referencia'] ?? null);
            }

            return $venta->fresh(['items', 'pagos']);
        });
    }

    /**
     * Solo el administrador puede vender por debajo del piso de la lista (costo + margen mínimo).
     * Evita que un precio digitado a mano deje la venta en pérdida.
     */
    public function validarPiso(Producto $producto, float $precio, ListaPrecio $lista): void
    {
        if (auth()->user()?->rol === 'admin' || $producto->costo_promedio <= 0) {
            return;
        }
        $piso = PrecioService::redondear($producto->costo_promedio * (1 + $lista->margen_minimo_pct / 100));
        if ($precio < $piso) {
            throw ValidationException::withMessages([
                'precio' => "{$producto->codigo}: el precio mínimo para la lista {$lista->nombre} es ".number_format($piso, 0, ',', '.').'. Solo un administrador puede vender por debajo.',
            ]);
        }
    }

    public function registrarPago(Venta $venta, float $monto, string $metodo, ?string $referencia = null): Pago
    {
        return DB::transaction(function () use ($venta, $monto, $metodo, $referencia) {
            // El saldo se revisa con la venta bloqueada: dos abonos simultáneos no pueden pasarse del total
            $venta = Venta::query()->lockForUpdate()->findOrFail($venta->id)->load('pagos');
            if ($venta->estado === 'anulada') {
                throw ValidationException::withMessages(['monto' => 'La venta está anulada.']);
            }
            if ($monto <= 0 || $monto > $venta->saldo + 0.01) {
                throw ValidationException::withMessages(['monto' => 'El pago debe ser mayor a 0 y no superar el saldo ('.number_format($venta->saldo, 0, ',', '.').').']);
            }

            $pago = $venta->pagos()->create([
                'fecha' => now()->toDateString(), 'monto' => $monto, 'metodo' => $metodo,
                'referencia' => $referencia, 'user_id' => auth()->id(),
            ]);
            app(CajaService::class)->ingresoPorPago($pago); // entra a caja (falla si el día está cerrado)

            return $pago;
        });
    }

    public function anular(Venta $venta, string $motivo): void
    {
        if ($venta->estado === 'anulada') {
            return;
        }
        DB::transaction(function () use ($venta, $motivo) {
            $venta = Venta::query()->lockForUpdate()->findOrFail($venta->id);
            if ($venta->estado === 'anulada') { // otra persona la anuló al mismo tiempo
                return;
            }
            foreach ($venta->items as $item) {
                $this->inventario->entrada($item->producto, $item->cantidad, 0, 'devolucion_venta', $venta, "Anulación {$venta->numero}");
            }
            foreach ($venta->pagos()->where('anulado', false)->get() as $pago) {
                app(CajaService::class)->anularPago($pago, "Anulación {$venta->numero}: $motivo");
            }
            $venta->update(['estado' => 'anulada', 'motivo_anulacion' => $motivo, 'anulada_en' => now()]);
        });
    }
}
