@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Reportes">
    <form class="card mb-6 flex flex-wrap items-end gap-3 p-4">
        <div><label>Desde</label><input type="date" name="desde" value="{{ $desde }}" class="input"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $hasta }}" class="input"></div>
        <button class="btn-dark">Ver</button>
    </form>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Ventas mostrador</p><p class="kpi-v">{{ F::pesos($resumen['ventas']) }}</p><p class="text-xs text-espresso-600">{{ $resumen['n'] }} ventas</p></div>
        <div data-tono="verde" class="kpi"><p class="kpi-l">Utilidad bruta ventas</p><p class="kpi-v">{{ F::pesos($resumen['ventas'] - $resumen['costo']) }}</p><p class="text-xs text-espresso-600">{{ $resumen['ventas'] > 0 ? F::num(($resumen['ventas'] - $resumen['costo']) / $resumen['ventas'] * 100, 1) : 0 }} % sobre venta</p></div>
        <div data-tono="azul" class="kpi"><p class="kpi-l">Taller entregado</p><p class="kpi-v">{{ F::pesos($taller->total) }}</p><p class="text-xs text-espresso-600">{{ $taller->n }} órdenes · M.O. {{ F::pesos($taller->mo) }}</p></div>
        <div data-tono="verde" class="kpi"><p class="kpi-l">Utilidad repuestos taller</p><p class="kpi-v">{{ F::pesos($taller->rep - $taller->costo) }}</p><p class="text-xs text-espresso-600">Repuestos {{ F::pesos($taller->rep) }}</p></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card">
            <div class="card-h"><h2 class="card-t">Ventas por tipo de cliente</h2></div>
            <table class="tabla"><thead><tr><th>Lista</th><th class="num">Ventas</th><th class="num">Total</th><th class="num">Utilidad</th></tr></thead><tbody>
            @forelse ($porLista as $l)<tr><td>{{ $l->nombre }}</td><td class="num">{{ $l->n }}</td><td class="num">{{ F::pesos($l->total) }}</td><td class="num">{{ F::pesos($l->utilidad) }}</td></tr>
            @empty<tr><td colspan="4" class="py-4 text-center text-espresso-600">Sin ventas en el periodo.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="card">
            <div class="card-h"><h2 class="card-t">Comisiones de técnicos</h2></div>
            <table class="tabla"><thead><tr><th>Técnico</th><th class="num">Órdenes</th><th class="num">Mano de obra</th><th class="num">Comisión</th></tr></thead><tbody>
            @forelse ($comisiones as $c)<tr><td>{{ $c->nombre }} <span class="text-xs text-espresso-600">({{ $c->comision_pct + 0 }} %)</span></td><td class="num">{{ $c->ordenes }}</td><td class="num">{{ F::pesos($c->mano_obra) }}</td><td class="num font-semibold">{{ F::pesos($c->mano_obra * $c->comision_pct / 100) }}</td></tr>
            @empty<tr><td colspan="4" class="py-4 text-center text-espresso-600">Sin órdenes entregadas en el periodo.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="card">
            <div class="card-h"><h2 class="card-t">Repuestos que más se mueven</h2></div>
            <table class="tabla"><thead><tr><th>Producto</th><th class="num">Unidades</th><th class="num">Venta</th></tr></thead><tbody>
            @forelse ($top as $t)<tr><td>@if ($p = $productos[$t->producto_id] ?? null)<a href="{{ route('productos.show', $p) }}" class="link">{{ $p->descripcion }}</a>@endif</td><td class="num">{{ F::num($t->cant, 2) }}</td><td class="num">{{ F::pesos($t->total) }}</td></tr>
            @empty<tr><td colspan="3" class="py-4 text-center text-espresso-600">Sin movimiento.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="card">
            <div class="card-h"><h2 class="card-t">Inventario por categoría (al costo)</h2></div>
            <table class="tabla"><thead><tr><th>Categoría</th><th class="num">Refs.</th><th class="num">Unidades</th><th class="num">Valor</th></tr></thead><tbody>
            @foreach ($inventario as $i)<tr><td>{{ $i->nombre }}</td><td class="num">{{ $i->refs }}</td><td class="num">{{ F::num($i->unidades, 2) }}</td><td class="num">{{ F::pesos($i->valor) }}</td></tr>@endforeach
            </tbody></table>
        </section>
    </div>
</x-layouts.app>
