<?php

namespace App\Http\Controllers;

use App\Models\ListaPrecio;
use App\Models\Producto;
use App\Services\PrecioService;
use Illuminate\Http\Request;

class BusquedaController extends Controller
{
    /** Búsqueda de productos con el precio de la lista indicada (para ventas y órdenes). */
    public function productos(Request $request, PrecioService $precios)
    {
        $lista = ListaPrecio::find($request->integer('lista')) ?? ListaPrecio::where('codigo', 'PUBLICO')->firstOrFail();

        $q = Producto::activos()->with('precios');
        if ($request->filled('ids')) {
            $q->whereIn('id', array_filter(array_map('intval', explode(',', $request->string('ids')))));
        } else {
            $q->buscar(trim((string) $request->string('q')))->orderByDesc('stock')->limit(15);
        }

        return $q->get()->map(fn (Producto $p) => [
            'id' => $p->id,
            'codigo' => $p->codigo,
            'descripcion' => $p->descripcion,
            'stock' => $p->stock,
            'precio' => $precios->precio($p, $lista),
            'costo' => $p->costo_promedio,
        ]);
    }
}
