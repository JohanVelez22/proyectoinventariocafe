<?php

namespace App\Services;

use App\Models\CierreCaja;
use App\Models\Compra;
use App\Models\Importacion;
use App\Models\MovimientoCaja;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\Venta;
use Illuminate\Support\Carbon;

/**
 * Números de la empresa para los reportes Acumulado, Diario y Por operaciones.
 * Utilidad bruta = lo vendido − su costo (ventas de mostrador y repuestos del taller) + mano de obra.
 * Resultado operativo = utilidad bruta − gastos operativos (egresos de caja marcados como gasto).
 * Las compras de mercancía NO son gasto: son inventario (su costo aparece cuando se vende).
 */
class ReporteFinancieroService
{
    public const OPERACIONES = [
        'ventas' => 'Ventas de mostrador',
        'ordenes' => 'Órdenes de servicio entregadas',
        'compras' => 'Compras nacionales',
        'importaciones' => 'Importaciones',
        'ingresos' => 'Ingresos de caja',
        'egresos' => 'Egresos de caja',
    ];

    public function acumulado(string $desde, string $hasta, string $agrupar = 'dia'): array
    {
        $ventas = Venta::where('estado', 'activa')->whereDate('fecha', '>=', $desde)->whereDate('fecha', '<=', $hasta)->get();
        $ordenes = OrdenServicio::where('estado', 'entregada')->whereDate('fecha_entrega', '>=', $desde)->whereDate('fecha_entrega', '<=', $hasta)->get();
        $caja = MovimientoCaja::vigentes()->with('concepto')->whereDate('fecha', '>=', $desde)->whereDate('fecha', '<=', $hasta)->get();

        $ventasTotal = (float) $ventas->sum('total');
        $ventasCosto = (float) $ventas->sum('costo_total');
        $mo = (float) $ordenes->sum('total_mano_obra');
        $rep = (float) $ordenes->sum('total_repuestos');
        $repCosto = (float) $ordenes->sum('costo_repuestos');
        $descTaller = (float) $ordenes->sum('descuento');
        $gastos = $caja->where('tipo', 'egreso')->filter(fn ($m) => $m->concepto->es_gasto);
        $utilidadBruta = ($ventasTotal - $ventasCosto) + ($mo + $rep - $descTaller - $repCosto);

        $porConcepto = fn ($tipo) => $caja->where('tipo', $tipo)->groupBy(fn ($m) => $m->concepto->nombre)
            ->map(fn ($g, $nombre) => ['concepto' => $nombre, 'n' => $g->count(), 'total' => round((float) $g->sum('monto'), 2), 'gasto' => (bool) $g->first()->concepto->es_gasto])
            ->sortByDesc('total')->values()->all();

        return [
            'desde' => $desde, 'hasta' => $hasta, 'agrupar' => $agrupar,
            'ventas' => ['n' => $ventas->count(), 'total' => $ventasTotal, 'costo' => $ventasCosto, 'utilidad' => $ventasTotal - $ventasCosto],
            'taller' => ['n' => $ordenes->count(), 'mano_obra' => $mo, 'repuestos' => $rep, 'costo_repuestos' => $repCosto, 'descuentos' => $descTaller,
                'total' => (float) $ordenes->sum('total'), 'utilidad' => $mo + $rep - $descTaller - $repCosto],
            'caja' => ['ingresos' => (float) $caja->where('tipo', 'ingreso')->sum('monto'), 'egresos' => (float) $caja->where('tipo', 'egreso')->sum('monto'),
                'ingresos_concepto' => $porConcepto('ingreso'), 'egresos_concepto' => $porConcepto('egreso')],
            'gastos' => (float) $gastos->sum('monto'),
            'utilidad_bruta' => $utilidadBruta,
            'resultado' => $utilidadBruta - (float) $gastos->sum('monto'),
            'compras' => (float) Compra::where('estado', 'recibida')->whereDate('fecha', '>=', $desde)->whereDate('fecha', '<=', $hasta)->sum('total'),
            'cartera' => $this->cartera(),
            'por_pagar' => (float) Compra::where('estado', 'recibida')->with('pagos')->get()->sum('saldo'),
            'serie' => $this->serie($desde, $hasta, $agrupar, $ventas, $ordenes, $caja),
        ];
    }

    public function diario(string $fecha): array
    {
        $caja = MovimientoCaja::with('concepto', 'user')->whereDate('fecha', $fecha)->orderBy('id')->get();

        return [
            'fecha' => $fecha,
            'resumen' => app(CajaService::class)->resumen($fecha),
            'cierre' => CierreCaja::whereDate('fecha', $fecha)->first(),
            'movimientos' => $caja,
            'ventas' => Venta::with('cliente')->whereDate('fecha', $fecha)->orderBy('id')->get(),
            'recibidas' => OrdenServicio::with('cliente', 'maquina')->whereDate('fecha_ingreso', $fecha)->get(),
            'entregadas' => OrdenServicio::with('cliente', 'maquina')->where('estado', 'entregada')->whereDate('fecha_entrega', $fecha)->get(),
            'compras' => Compra::with('proveedor')->whereDate('fecha', $fecha)->get(),
        ];
    }

    /** @return array{filas: array, total: float, columnas: array<int, array{0:string,1:string}>} columnas: [nombre, tipo texto|pesos|decimal] */
    public function operaciones(string $tipo, string $desde, string $hasta): array
    {
        $entre = fn ($q, $col) => $q->whereDate($col, '>=', $desde)->whereDate($col, '<=', $hasta);

        return match ($tipo) {
            'ventas' => $this->tabla([['Número', 'texto'], ['Fecha', 'texto'], ['Cliente', 'texto'], ['Estado', 'texto'], ['Total', 'pesos'], ['Costo', 'pesos'], ['Utilidad', 'pesos']],
                $entre(Venta::with('cliente'), 'fecha')->orderBy('fecha')->get()
                    ->map(fn ($v) => [$v->numero, $v->fecha->format('d/m/Y'), $v->cliente->nombre, ucfirst($v->estado), $v->total, $v->costo_total, $v->estado === 'activa' ? $v->total - $v->costo_total : 0]),
                fn ($f) => $f[3] === 'Activa' ? $f[4] : 0),
            'ordenes' => $this->tabla([['Orden', 'texto'], ['Entrega', 'texto'], ['Cliente', 'texto'], ['Máquina', 'texto'], ['Mano de obra', 'pesos'], ['Repuestos', 'pesos'], ['Total', 'pesos']],
                $entre(OrdenServicio::with('cliente', 'maquina')->where('estado', 'entregada'), 'fecha_entrega')->orderBy('fecha_entrega')->get()
                    ->map(fn ($o) => [$o->numero, $o->fecha_entrega->format('d/m/Y'), $o->cliente->nombre, trim($o->maquina->marca.' '.$o->maquina->modelo), $o->total_mano_obra, $o->total_repuestos, $o->total]),
                fn ($f) => $f[6]),
            'compras' => $this->tabla([['Número', 'texto'], ['Fecha', 'texto'], ['Proveedor', 'texto'], ['Factura', 'texto'], ['Estado', 'texto'], ['Total', 'pesos'], ['Por pagar', 'pesos']],
                $entre(Compra::with('proveedor', 'pagos'), 'fecha')->orderBy('fecha')->get()
                    ->map(fn ($c) => [$c->numero, $c->fecha->format('d/m/Y'), $c->proveedor->nombre, $c->factura_proveedor, ucfirst($c->estado), $c->total, $c->saldo]),
                fn ($f) => $f[4] === 'Recibida' ? $f[5] : 0),
            'importaciones' => $this->tabla([['Número', 'texto'], ['Fecha', 'texto'], ['Proveedor', 'texto'], ['Factura', 'texto'], ['Estado', 'texto'], ['Unidades', 'decimal'], ['Costo puesto', 'pesos']],
                $entre(Importacion::with('proveedor', 'items'), 'fecha')->orderBy('fecha')->get()
                    ->map(fn ($i) => [$i->numero, $i->fecha->format('d/m/Y'), $i->proveedor->nombre, $i->factura_proveedor, ucfirst($i->estado), $i->items->sum('cantidad'),
                        round((float) $i->items->sum(fn ($it) => $it->cantidad * (float) $it->costo_unitario))]),
                fn ($f) => $f[6]),
            'ingresos', 'egresos' => $this->tabla([['Fecha', 'texto'], ['Concepto', 'texto'], ['Detalle', 'texto'], ['Tercero', 'texto'], ['Método', 'texto'], ['Estado', 'texto'], ['Monto', 'pesos']],
                $entre(MovimientoCaja::with('concepto')->where('tipo', rtrim($tipo, 's')), 'fecha')->orderBy('fecha')->orderBy('id')->get()
                    ->map(fn ($m) => [$m->fecha->format('d/m/Y'), $m->concepto->nombre, $m->descripcion, $m->tercero, Pago::METODOS[$m->metodo] ?? $m->metodo,
                        $m->anulado ? 'Anulado' : 'Vigente', $m->monto]),
                fn ($f) => $f[5] === 'Vigente' ? $f[6] : 0),
            default => abort(404),
        };
    }

    public function cartera(): float
    {
        $ventas = Venta::where('estado', 'activa')->with('pagos')->get()->sum('saldo');
        $ordenes = OrdenServicio::where('estado', 'entregada')->with('pagos')->get()->sum('saldo');

        return round((float) $ventas + (float) $ordenes, 2);
    }

    private function tabla(array $columnas, $filas, callable $suma): array
    {
        $filas = $filas->values()->all();

        return ['columnas' => $columnas, 'filas' => $filas, 'total' => round(array_sum(array_map($suma, $filas)), 2)];
    }

    private function serie(string $desde, string $hasta, string $agrupar, $ventas, $ordenes, $caja): array
    {
        $formato = $agrupar === 'mes' ? 'Y-m' : 'Y-m-d';
        $clave = fn ($fecha) => Carbon::parse($fecha)->format($formato);
        $periodos = [];
        $cursor = Carbon::parse($desde)->startOfDay();
        $fin = Carbon::parse($hasta)->endOfDay();
        $limite = 0;
        while ($cursor <= $fin && $limite++ < 1000) {
            $periodos[$cursor->format($formato)] = ['periodo' => $agrupar === 'mes' ? $cursor->translatedFormat('M Y') : $cursor->format('d/m'),
                'ventas' => 0, 'taller' => 0, 'ingresos' => 0, 'egresos' => 0];
            $agrupar === 'mes' ? $cursor->addMonthNoOverflow()->startOfMonth() : $cursor->addDay();
        }
        foreach ($ventas as $v) {
            $periodos[$clave($v->fecha)]['ventas'] += $v->total;
        }
        foreach ($ordenes as $o) {
            $periodos[$clave($o->fecha_entrega)]['taller'] += $o->total;
        }
        foreach ($caja as $m) {
            $periodos[$clave($m->fecha)][$m->tipo === 'ingreso' ? 'ingresos' : 'egresos'] += $m->monto;
        }

        return array_values(array_filter($periodos, fn ($p) => isset($p['periodo'])));
    }
}
