<?php

namespace App\Http\Controllers;

use App\Models\Maquina;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $inicioMes = now()->startOfMonth()->toDateString();
        $ventasMes = Venta::where('estado', 'activa')->whereDate('fecha', '>=', $inicioMes);
        $ordenesEntregadasMes = OrdenServicio::where('estado', 'entregada')->where('fecha_entrega', '>=', $inicioMes);

        return view('dashboard', [
            'kpi' => [
                'ventas_mes' => (clone $ventasMes)->sum('total'),
                'utilidad_mes' => (clone $ventasMes)->sum('total') - (clone $ventasMes)->sum('costo_total'),
                'taller_mes' => (clone $ordenesEntregadasMes)->sum('total'),
                'ordenes_abiertas' => OrdenServicio::abiertas()->count(),
                'valor_inventario' => (float) Producto::activos()->selectRaw('COALESCE(SUM(stock * costo_promedio),0) v')->value('v'),
                'referencias' => Producto::activos()->count(),
                'stock_bajo' => Producto::stockBajo()->count(),
            ],
            'porEstado' => OrdenServicio::abiertas()->selectRaw('estado, COUNT(*) n')->groupBy('estado')->pluck('n', 'estado'),
            'ordenes' => OrdenServicio::abiertas()->with('cliente', 'maquina', 'tecnico.fotos', 'tecnico.user.fotos')
                ->orderByRaw("CASE prioridad WHEN 'alta' THEN 0 WHEN 'normal' THEN 1 ELSE 2 END")->orderBy('fecha_ingreso')->limit(8)->get(),
            'stockBajo' => Producto::stockBajo()->orderBy('stock')->limit(8)->get(),
            'preventivos' => Maquina::with('cliente')->whereNotNull('proximo_mantenimiento')
                ->whereDate('proximo_mantenimiento', '<=', now()->addDays(15)->toDateString())->orderBy('proximo_mantenimiento')->limit(6)->get(),
            'ultimasVentas' => Venta::with('cliente')->latest('id')->limit(5)->get(),
            'graficos' => $this->graficos(),
        ]);
    }

    /** Series para Chart.js: ingresos de 30 días (mostrador vs taller) e inventario por categoría. */
    private function graficos(): array
    {
        $desde = now()->subDays(29)->startOfDay();
        $ventas = Venta::where('estado', 'activa')->whereDate('fecha', '>=', $desde->toDateString())
            ->selectRaw('date(fecha) d, SUM(total) t')->groupByRaw('date(fecha)')->pluck('t', 'd');
        $taller = OrdenServicio::where('estado', 'entregada')->where('fecha_entrega', '>=', $desde)
            ->selectRaw('date(fecha_entrega) d, SUM(total) t')->groupByRaw('date(fecha_entrega)')->pluck('t', 'd');

        $dias = collect(range(0, 29))->map(fn ($i) => $desde->copy()->addDays($i));
        $clave = fn ($d) => $d->toDateString();

        $categorias = DB::table('productos')->join('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->where('productos.activo', true)->selectRaw('categorias.nombre, SUM(productos.stock * productos.costo_promedio) v')
            ->groupBy('categorias.nombre')->orderByDesc('v')->limit(8)->get();

        return [
            'dias' => $dias->map(fn ($d) => $d->format('d/m'))->all(),
            'ventas' => $dias->map(fn ($d) => (float) ($ventas[$clave($d)] ?? 0))->all(),
            'taller' => $dias->map(fn ($d) => (float) ($taller[$clave($d)] ?? 0))->all(),
            'categorias' => $categorias->pluck('nombre')->all(),
            'valores' => $categorias->pluck('v')->map(fn ($v) => round((float) $v))->all(),
        ];
    }
}
