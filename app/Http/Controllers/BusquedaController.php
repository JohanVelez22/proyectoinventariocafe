<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\ListaPrecio;
use App\Models\Maquina;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\PrecioService;
use App\Support\Formato;
use Illuminate\Http\Request;

class BusquedaController extends Controller
{
    /** Buscador global de la barra superior: repuestos, clientes, máquinas, órdenes y ventas. */
    public function global(Request $request)
    {
        $t = trim((string) $request->string('q'));
        if (mb_strlen($t) < 2) {
            return [];
        }
        $u = $request->user();
        $like = "%{$t}%";
        $grupos = [];

        $grupos['Repuestos'] = Producto::activos()->buscar($t)->orderByDesc('stock')->limit(6)->get()
            ->map(fn ($p) => ['titulo' => $p->descripcion, 'detalle' => $p->codigo, 'extra' => 'Stock '.Formato::num($p->stock, 2), 'url' => route('productos.show', $p)]);

        $grupos['Clientes'] = Cliente::where(fn ($q) => $q->where('nombre', 'like', $like)->orWhere('documento', 'like', $like)->orWhere('telefono', 'like', $like))
            ->limit(5)->get()->map(fn ($c) => ['titulo' => $c->nombre, 'detalle' => trim($c->tipo_documento.' '.$c->documento.' · '.$c->telefono, ' ·'), 'extra' => $c->tipo_nombre, 'url' => route('clientes.show', $c)]);

        $grupos['Máquinas'] = Maquina::with('cliente')->where(fn ($q) => $q->where('serie', 'like', $like)->orWhere('marca', 'like', $like)->orWhere('modelo', 'like', $like))
            ->limit(5)->get()->map(fn ($m) => ['titulo' => trim($m->marca.' '.$m->modelo), 'detalle' => $m->cliente->nombre, 'extra' => $m->serie, 'url' => route('maquinas.show', $m)]);

        $grupos['Órdenes de servicio'] = OrdenServicio::with('cliente', 'maquina')->where(fn ($q) => $q->where('numero', 'like', $like)->orWhere('codigo_consulta', 'like', $like))
            ->latest('id')->limit(5)->get()->map(fn ($o) => ['titulo' => $o->numero.' · '.$o->maquina->marca, 'detalle' => $o->cliente->nombre, 'extra' => $o->estado_nombre, 'url' => route('ordenes.show', $o)]);

        if ($u->tieneRol('vendedor')) {
            $grupos['Ventas'] = Venta::with('cliente')->where('numero', 'like', $like)->latest('id')->limit(5)->get()
                ->map(fn ($v) => ['titulo' => $v->numero, 'detalle' => $v->cliente->nombre, 'extra' => Formato::pesos($v->total), 'url' => route('ventas.show', $v)]);
        }

        return collect($grupos)->filter(fn ($items) => $items->isNotEmpty())
            ->map(fn ($items, $grupo) => ['grupo' => $grupo, 'items' => $items->values()])->values();
    }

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
