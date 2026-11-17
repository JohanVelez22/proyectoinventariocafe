<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\OrdenServicio;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Cartera: quién le debe a la empresa (ventas y órdenes con saldo) y cuánto se le debe a los proveedores
 * (compras a crédito recibidas). Los abonos se registran en cada documento; aquí se ve todo junto.
 */
class CarteraController extends Controller
{
    public function index(Request $request)
    {
        $hoy = now()->startOfDay();
        $admin = $request->user()->rol === 'admin'; // lo que se le debe a proveedores (costos) solo lo ve el administrador

        $ventas = Venta::with(['cliente', 'pagos'])->where('estado', '!=', 'anulada')->get()
            ->filter(fn ($v) => $v->saldo > 0.5)
            ->map(fn ($v) => (object) [
                'tipo' => 'Venta', 'numero' => $v->numero, 'url' => route('ventas.show', $v), 'cliente' => $v->cliente,
                'fecha' => $v->fecha, 'total' => $v->total, 'pagado' => $v->pagado, 'saldo' => $v->saldo,
                'detalle' => null, 'pendiente_entrega' => false,
            ]);

        $ordenes = OrdenServicio::with(['cliente', 'maquina', 'pagos'])->where('estado', '!=', 'cancelada')->get()
            ->filter(fn ($o) => $o->saldo > 0.5)
            ->map(fn ($o) => (object) [
                'tipo' => 'Orden', 'numero' => $o->numero, 'url' => route('ordenes.show', $o), 'cliente' => $o->cliente,
                'fecha' => $o->fecha_entrega ?? $o->fecha_ingreso, 'total' => $o->total, 'pagado' => $o->pagado, 'saldo' => $o->saldo,
                'detalle' => trim($o->maquina->marca.' '.$o->maquina->modelo).' · '.$o->estado_nombre,
                // Mientras la máquina siga en el taller el saldo aún no es deuda: se cobra al entregar
                'pendiente_entrega' => $o->estado !== 'entregada',
            ]);

        $porCobrar = $ventas->concat($ordenes)
            ->each(fn ($d) => $d->dias = (int) $d->fecha->copy()->startOfDay()->diffInDays($hoy))
            ->groupBy(fn ($d) => $d->cliente->id)
            ->map(fn (Collection $docs) => (object) [
                'cliente' => $docs->first()->cliente,
                'docs' => $docs->sortBy('fecha')->values(),
                'saldo' => $docs->sum('saldo'),
                'exigible' => $docs->where('pendiente_entrega', false)->sum('saldo'),
                'dias' => $docs->where('pendiente_entrega', false)->max('dias') ?? 0,
            ])
            ->sortByDesc('exigible')->values();

        $porPagar = ! $admin ? collect() : Compra::with(['proveedor', 'pagos'])->where('estado', 'recibida')->get()
            ->filter(fn ($c) => $c->saldo > 0.5)
            ->map(function ($c) use ($hoy) {
                $c->dias = (int) $c->fecha->copy()->startOfDay()->diffInDays($hoy);

                return $c;
            })
            ->groupBy('proveedor_id')
            ->map(fn (Collection $compras) => (object) [
                'proveedor' => $compras->first()->proveedor,
                'compras' => $compras->sortBy('fecha')->values(),
                'saldo' => $compras->sum('saldo'),
                'dias' => $compras->max('dias'),
            ])
            ->sortByDesc('saldo')->values();

        $exigibles = $porCobrar->flatMap->docs->where('pendiente_entrega', false);

        return view('cartera.index', [
            'porCobrar' => $porCobrar,
            'porPagar' => $porPagar,
            'admin' => $admin,
            'totales' => [
                'cobrar' => $exigibles->sum('saldo'),
                'vencido' => $exigibles->where('dias', '>', 30)->sum('saldo'),
                'taller' => $porCobrar->flatMap->docs->where('pendiente_entrega', true)->sum('saldo'),
                'pagar' => $porPagar->sum('saldo'),
            ],
        ]);
    }
}
