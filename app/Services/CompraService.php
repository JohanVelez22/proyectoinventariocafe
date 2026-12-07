<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\ConceptoCaja;
use App\Models\Configuracion;
use App\Models\MovimientoCaja;
use App\Models\Producto;
use App\Support\Formato;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Compras nacionales en pesos. Al recibir: entra el stock al costo (con IVA si la empresa lo toma como
 * costo, igual que en las importaciones), se recalcula el costo promedio y, si es de contado, sale el
 * dinero de caja. Las compras a crédito quedan como cuenta por pagar hasta que se registran sus pagos.
 */
class CompraService
{
    public function __construct(private InventarioService $inventario, private CajaService $caja) {}

    public function recalcular(Compra $compra): void
    {
        $subtotal = round((float) $compra->items()->sum('total'), 2);
        $iva = round($subtotal * $compra->iva_pct / 100, 2);
        $compra->update(['subtotal' => $subtotal, 'iva' => $iva, 'total' => round($subtotal + $iva, 2)]);
    }

    /** Costo unitario que entra al inventario. */
    public function costoInventario(Compra $compra, float $costoUnitario): float
    {
        $conIva = (bool) Configuracion::valor('iva_como_costo');

        return round($costoUnitario * ($conIva ? 1 + $compra->iva_pct / 100 : 1), 2);
    }

    public function recibir(Compra $compra): Compra
    {
        if ($compra->estado !== 'borrador') {
            throw ValidationException::withMessages(['estado' => 'Solo se recibe una compra en borrador.']);
        }
        if ($compra->items()->count() === 0) {
            throw ValidationException::withMessages(['items' => 'La compra no tiene productos.']);
        }
        if ($compra->forma_pago === 'contado') {
            $this->caja->asegurarAbierto(now()->toDateString());
        }

        return DB::transaction(function () use ($compra) {
            $compra = Compra::lockForUpdate()->findOrFail($compra->id);
            if ($compra->estado !== 'borrador') { // otra persona la recibió al mismo tiempo
                throw ValidationException::withMessages(['estado' => 'Solo se recibe una compra en borrador.']);
            }
            $this->recalcular($compra);
            $otros = null;
            foreach ($compra->items as $item) {
                $producto = $item->producto_id ? Producto::find($item->producto_id) : Producto::where('codigo', $item->codigo)->first();
                if (! $producto) {
                    $categoria = $item->categoria_id ?: ($otros ??= Categoria::firstOrCreate(['nombre' => 'Otros']))->id;
                    $producto = Producto::create(['codigo' => $item->codigo, 'descripcion' => $item->descripcion,
                        'categoria_id' => $categoria, 'proveedor_id' => $compra->proveedor_id, 'stock_minimo' => 1]);
                    $item->update(['producto_id' => $producto->id]);
                }
                $costo = $this->costoInventario($compra, $item->costo_unitario);
                $this->inventario->entrada($producto, $item->cantidad, $costo, 'entrada_compra', $compra,
                    "{$compra->numero} · {$compra->proveedor->nombre}");

                $producto->refresh();
                $producto->ultimo_costo = $costo;
                // Precio público: el que se escribió en la compra manda; si no, la regla de factores del Excel
                // cuando el producto no tenía precio o se pidió actualizar
                if ($item->precio_venta > 0) {
                    $producto->precio_publico = PrecioService::redondear((float) $item->precio_venta);
                } elseif ($compra->actualizar_precios || $producto->precio_publico <= 0) {
                    $alto = $costo > Configuracion::num('umbral_costo_alto');
                    $factor = $alto ? Configuracion::num('factor_ganancia_alto') * Configuracion::num('factor_gastos_alto')
                        : Configuracion::num('factor_ganancia') * Configuracion::num('factor_gastos');
                    $producto->precio_publico = PrecioService::redondear($costo * $factor);
                }
                $producto->save();
            }
            $compra->update(['estado' => 'recibida', 'recibida_en' => now()]);

            if ($compra->forma_pago === 'contado' && $compra->total > 0) {
                $this->caja->registrar('egreso', ConceptoCaja::porClave('compra'), $compra->total, $compra->metodo, null,
                    $compra->proveedor->nombre, "Compra {$compra->numero}".($compra->factura_proveedor ? " · factura {$compra->factura_proveedor}" : ''), $compra);
            }

            return $compra->fresh(['items', 'pagos']);
        });
    }

    /** Pago (total o parcial) de una compra a crédito. */
    public function pagar(Compra $compra, float $monto, string $metodo): MovimientoCaja
    {
        return DB::transaction(function () use ($compra, $monto, $metodo) {
            // El saldo se revisa con la compra bloqueada: dos pagos simultáneos no pueden pasarse del total
            $compra = Compra::query()->lockForUpdate()->findOrFail($compra->id)->load('pagos', 'proveedor');
            if ($compra->estado !== 'recibida') {
                throw ValidationException::withMessages(['monto' => 'Solo se pagan compras recibidas.']);
            }
            if ($monto <= 0 || $monto > $compra->saldo + 0.01) {
                throw ValidationException::withMessages(['monto' => 'El pago debe ser mayor a 0 y no superar el saldo ('.Formato::pesos($compra->saldo).').']);
            }

            return $this->caja->registrar('egreso', ConceptoCaja::porClave('compra'), $monto, $metodo, null,
                $compra->proveedor->nombre, "Pago compra {$compra->numero}", $compra);
        });
    }

    /** Anula la compra: saca del inventario lo que entró y anula los pagos de caja. */
    public function anular(Compra $compra, string $motivo): void
    {
        if ($compra->estado === 'anulada') {
            return;
        }
        DB::transaction(function () use ($compra, $motivo) {
            $compra = Compra::lockForUpdate()->findOrFail($compra->id);
            if ($compra->estado === 'anulada') { // otra persona la anuló al mismo tiempo
                return;
            }
            if ($compra->estado === 'recibida') {
                foreach ($compra->items()->with('producto')->get() as $item) {
                    $this->inventario->salida($item->producto, $item->cantidad, 'devolucion_compra', $compra, "Anulación {$compra->numero}");
                }
                foreach ($compra->pagos()->where('anulado', false)->get() as $mov) {
                    $this->caja->anular($mov, "Anulación {$compra->numero}: $motivo", true);
                }
            }
            $compra->update(['estado' => 'anulada', 'motivo_anulacion' => $motivo]);
        });
    }
}
