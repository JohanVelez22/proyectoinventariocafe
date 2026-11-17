<?php

namespace App\Http\Controllers;

use App\Models\Maquina;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Venta;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $inicioMes = now()->startOfMonth()->toDateString();
        $ventasMes = Venta::where('estado', 'activa')->where('fecha', '>=', $inicioMes);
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
            'ordenes' => OrdenServicio::abiertas()->with('cliente', 'maquina', 'tecnico')
                ->orderByRaw("CASE prioridad WHEN 'alta' THEN 0 WHEN 'normal' THEN 1 ELSE 2 END")->orderBy('fecha_ingreso')->limit(8)->get(),
            'stockBajo' => Producto::stockBajo()->orderBy('stock')->limit(8)->get(),
            'preventivos' => Maquina::with('cliente')->whereNotNull('proximo_mantenimiento')
                ->where('proximo_mantenimiento', '<=', now()->addDays(15)->toDateString())->orderBy('proximo_mantenimiento')->limit(6)->get(),
            'ultimasVentas' => Venta::with('cliente')->latest('id')->limit(5)->get(),
        ]);
    }
}
