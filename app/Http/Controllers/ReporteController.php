<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\OrdenRepuesto;
use App\Models\OrdenTrabajo;
use App\Models\Producto;
use App\Models\Venta;
use App\Models\VentaItem;
use App\Services\ReporteFinancieroService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteController extends Controller
{
    public function __construct(private ReporteFinancieroService $reportes) {}

    /** Acumulado: cómo va la empresa en un periodo. */
    public function index(Request $request)
    {
        [$desde, $hasta] = $this->periodo($request);

        $ventas = Venta::where('estado', 'activa')->whereDate('fecha', '>=', $desde)->whereDate('fecha', '<=', $hasta);
        $porLista = (clone $ventas)->join('listas_precio', 'listas_precio.id', '=', 'ventas.lista_precio_id')
            ->selectRaw('listas_precio.nombre, COUNT(*) n, SUM(total) total, SUM(total - costo_total) utilidad')
            ->groupBy('listas_precio.nombre')->get();

        // Productos más vendidos (mostrador + taller)
        $vendidos = VentaItem::query()->join('ventas', 'ventas.id', '=', 'venta_items.venta_id')
            ->where('ventas.estado', 'activa')->whereDate('ventas.fecha', '>=', $desde)->whereDate('ventas.fecha', '<=', $hasta)
            ->selectRaw('venta_items.producto_id, SUM(venta_items.cantidad) cant, SUM(venta_items.total) total')->groupBy('venta_items.producto_id');
        $usados = OrdenRepuesto::query()->join('ordenes_servicio as o', 'o.id', '=', 'orden_repuestos.orden_servicio_id')
            ->where('o.estado', '!=', 'cancelada')->whereDate('o.fecha_ingreso', '>=', $desde)->whereDate('o.fecha_ingreso', '<=', $hasta)
            ->selectRaw('orden_repuestos.producto_id, SUM(orden_repuestos.cantidad) cant, SUM(orden_repuestos.total) total')->groupBy('orden_repuestos.producto_id');
        $top = DB::query()->fromSub($vendidos->unionAll($usados), 't')
            ->selectRaw('producto_id, SUM(cant) cant, SUM(total) total')->groupBy('producto_id')
            ->orderByDesc('total')->limit(15)->get();
        $productos = Producto::whereIn('id', $top->pluck('producto_id'))->get()->keyBy('id');

        // Comisiones de técnicos sobre la mano de obra de órdenes entregadas en el periodo
        $comisiones = OrdenTrabajo::query()
            ->join('ordenes_servicio as o', 'o.id', '=', 'orden_trabajos.orden_servicio_id')
            ->join('tecnicos as t', 't.id', '=', 'orden_trabajos.tecnico_id')
            ->where('o.estado', 'entregada')->whereBetween(DB::raw('date(o.fecha_entrega)'), [$desde, $hasta])
            ->selectRaw('t.nombre, t.comision_pct, COUNT(DISTINCT o.id) ordenes, SUM(orden_trabajos.total) mano_obra')
            ->groupBy('t.nombre', 't.comision_pct')->get();

        $inventario = Categoria::query()->join('productos as p', 'p.categoria_id', '=', 'categorias.id')
            ->where('p.activo', true)
            ->selectRaw('categorias.nombre, COUNT(*) refs, SUM(p.stock) unidades, SUM(p.stock * p.costo_promedio) valor')
            ->groupBy('categorias.nombre')->orderByDesc('valor')->get();

        $taller = DB::table('ordenes_servicio')->where('estado', 'entregada')
            ->whereBetween(DB::raw('date(fecha_entrega)'), [$desde, $hasta])
            ->selectRaw('COUNT(*) n, COALESCE(SUM(total_mano_obra),0) mo, COALESCE(SUM(total_repuestos),0) rep, COALESCE(SUM(costo_repuestos),0) costo, COALESCE(SUM(total),0) total')
            ->first();

        return view('reportes.index', [
            'desde' => $desde, 'hasta' => $hasta,
            'a' => $this->reportes->acumulado($desde, $hasta, $request->input('agrupar') === 'mes' ? 'mes' : 'dia'),
            'resumen' => [
                'ventas' => (clone $ventas)->sum('total'),
                'costo' => (clone $ventas)->sum('costo_total'),
                'n' => (clone $ventas)->count(),
            ],
            'porLista' => $porLista, 'top' => $top, 'productos' => $productos,
            'comisiones' => $comisiones, 'inventario' => $inventario, 'taller' => $taller,
        ]);
    }

    /** Diario: todo lo que pasó en un día. */
    public function diario(Request $request)
    {
        $fecha = $request->input('fecha', now()->toDateString());
        $request->validate(['fecha' => 'nullable|date']);

        return view('reportes.diario', ['d' => $this->reportes->diario($fecha)]);
    }

    /** Por operaciones: listado filtrable de ventas, órdenes, compras, importaciones, ingresos o egresos. */
    public function operaciones(Request $request)
    {
        [$desde, $hasta] = $this->periodo($request);
        $tipo = array_key_exists($request->tipo, ReporteFinancieroService::OPERACIONES) ? $request->tipo : 'ventas';

        return view('reportes.operaciones', ['tipo' => $tipo, 'desde' => $desde, 'hasta' => $hasta,
            'o' => $this->reportes->operaciones($tipo, $desde, $hasta)]);
    }

    /** @return array{0:string,1:string} periodo validado (por defecto: mes en curso) */
    private function periodo(Request $request): array
    {
        $request->validate(['desde' => 'nullable|date', 'hasta' => 'nullable|date|after_or_equal:desde']);

        return [$request->input('desde', now()->startOfMonth()->toDateString()), $request->input('hasta', now()->toDateString())];
    }
}
