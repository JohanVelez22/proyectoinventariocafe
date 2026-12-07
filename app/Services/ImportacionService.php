<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Importacion;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportacionService
{
    public function __construct(private CosteoImportacion $costeo, private InventarioService $inventario) {}

    /**
     * Recibe la mercancía: crea los productos que no existan, entra el stock al costo puesto,
     * recalcula el costo promedio y (si se pidió) actualiza precio público, sugerido y máximo.
     */
    public function recibir(Importacion $imp): Importacion
    {
        if ($imp->estado !== 'borrador') {
            throw ValidationException::withMessages(['estado' => 'Solo se puede recibir una importación en borrador.']);
        }
        if ($imp->items()->count() === 0) {
            throw ValidationException::withMessages(['items' => 'La importación no tiene líneas.']);
        }

        return DB::transaction(function () use ($imp) {
            $imp = Importacion::query()->lockForUpdate()->findOrFail($imp->id);
            if ($imp->estado !== 'borrador') { // otra persona la recibió al mismo tiempo
                throw ValidationException::withMessages(['estado' => 'Solo se puede recibir una importación en borrador.']);
            }
            $calc = $this->costeo->paraImportacion($imp);
            $categoriaOtros = null;

            foreach ($imp->items as $item) {
                $c = $calc['lineas'][$item->id];

                $producto = $item->producto_id ? Producto::find($item->producto_id) : Producto::where('codigo', $item->codigo)->first();
                if (! $producto) {
                    $categoriaOtros ??= Categoria::firstOrCreate(['nombre' => 'Otros']);
                    $producto = Producto::create([
                        'codigo' => $item->codigo,
                        'descripcion' => $item->descripcion,
                        'categoria_id' => $categoriaOtros->id,
                        'proveedor_id' => $imp->proveedor_id,
                        'peso_g' => $item->peso_g,
                        'stock_minimo' => 1,
                    ]);
                }

                $item->update([
                    'producto_id' => $producto->id,
                    'costo_unitario' => round($c['costo_unitario'], 2),
                    'precio_calculado' => round($c['precio_calculado'], 2),
                ]);

                $this->inventario->entrada($producto, $item->cantidad, round($c['costo_unitario'], 2), 'entrada_importacion', $imp,
                    "{$imp->numero} · factura {$imp->factura_proveedor}");

                $producto->refresh();
                $producto->ultimo_costo = round($c['costo_unitario'], 2);
                $producto->proveedor_id ??= $imp->proveedor_id;
                if ($item->peso_g) {
                    $producto->peso_g = $item->peso_g;
                }
                if ($imp->actualizar_precios) {
                    $producto->precio_publico = PrecioService::redondear($c['precio_calculado']);
                    if ($item->precio_sugerido) {
                        $producto->precio_sugerido = $item->precio_sugerido;
                    }
                    if ($item->precio_maximo) {
                        $producto->precio_maximo = $item->precio_maximo;
                    }
                }
                $producto->save();
            }

            $imp->update(['estado' => 'recibida', 'recibida_en' => now()]);

            return $imp;
        });
    }

    /** Anula una importación recibida: saca el stock que entró (si todavía está). */
    public function anular(Importacion $imp): void
    {
        DB::transaction(function () use ($imp) {
            $imp = Importacion::query()->lockForUpdate()->findOrFail($imp->id);
            if ($imp->estado === 'anulada') { // otra persona la anuló al mismo tiempo
                return;
            }
            if ($imp->estado === 'recibida') {
                foreach ($imp->items as $item) {
                    $this->inventario->salida($item->producto, $item->cantidad, 'ajuste_salida', $imp, "Anulación {$imp->numero}");
                }
            }
            $imp->update(['estado' => 'anulada']);
        });
    }
}
