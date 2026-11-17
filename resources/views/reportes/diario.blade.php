@php use App\Support\Formato as F; $r = $d['resumen']; @endphp
<x-layouts.app :titulo="'Reporte diario · '.\Illuminate\Support\Carbon::parse($d['fecha'])->format('d/m/Y')">
    @include('reportes._pestanas')
    <form class="card mb-4 flex flex-wrap items-end gap-3 p-4">
        <div class="w-44"><label>Día</label><input type="date" name="fecha" value="{{ $d['fecha'] }}" class="input"></div>
        <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Ver</button>
        <a href="{{ route('reportes.diario', ['fecha' => \Illuminate\Support\Carbon::parse($d['fecha'])->subDay()->toDateString()]) }}" class="btn-light">← Anterior</a>
        <a href="{{ route('reportes.diario', ['fecha' => \Illuminate\Support\Carbon::parse($d['fecha'])->addDay()->toDateString()]) }}" class="btn-light">Siguiente →</a>
        <div class="ml-auto"><x-exportar conjunto="diario" :params="['fecha' => $d['fecha']]" /></div>
    </form>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div data-tono="verde" class="kpi"><p class="kpi-l">Ingresos</p><p class="kpi-v">{{ F::pesos($r['ingresos']) }}</p><p class="kpi-s">{{ F::cuenta($d['ventas']->where('estado', 'activa')->count(), 'venta', 'ventas') }} · {{ F::cuenta($d['entregadas']->count(), 'entrega', 'entregas') }} del taller</p></div>
        <div data-tono="rojo" class="kpi"><p class="kpi-l">Egresos</p><p class="kpi-v">{{ F::pesos($r['egresos']) }}</p><p class="kpi-s">Gastos y pagos a proveedores</p></div>
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Neto del día</p><p class="kpi-v {{ $r['neto'] < 0 ? 'text-red-700' : '' }}">{{ F::pesos($r['neto']) }}</p><p class="kpi-s">Efectivo esperado {{ F::pesos($r['efectivo_esperado']) }}</p></div>
        <a href="{{ route('caja.cierre', ['fecha' => $d['fecha']]) }}" data-tono="{{ $d['cierre'] && ! $d['cierre']->abierto ? 'verde' : 'azul' }}" class="kpi transition hover:border-cobre-500/60">
            <p class="kpi-l">Cierre de caja</p><p class="kpi-v">{{ $d['cierre'] && ! $d['cierre']->abierto ? 'Cerrada' : 'Sin cerrar' }}</p>
            <p class="kpi-s">{{ $d['cierre'] ? 'Diferencia '.F::pesos($d['cierre']->diferencia) : 'Ir al arqueo →' }}</p></a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_20rem]">
        <section class="card min-w-0">
            <div class="card-h"><h2 class="card-t">Movimientos de caja</h2></div>
            <table class="tabla">
                <thead><tr><th>Hora</th><th>Concepto</th><th>Detalle</th><th>Método</th><th class="num">Ingreso</th><th class="num">Egreso</th></tr></thead>
                <tbody>
                @forelse ($d['movimientos'] as $m)
                    <tr class="{{ $m->anulado ? 'opacity-50' : '' }}">
                        <td>{{ $m->created_at->format('H:i') }}</td><td>{{ $m->concepto->nombre }}</td>
                        <td class="min-w-48"><span class="{{ $m->anulado ? 'line-through' : '' }}">{{ $m->descripcion }}</span>@if ($m->anulado)<span class="badge ml-1 bg-red-100 text-red-700">Anulado</span>@endif</td>
                        <td class="text-xs">{{ \App\Models\Pago::METODOS[$m->metodo] ?? $m->metodo }}</td>
                        <td class="num text-emerald-700">{{ $m->tipo === 'ingreso' ? F::pesos($m->monto) : '' }}</td><td class="num text-red-700">{{ $m->tipo === 'egreso' ? F::pesos($m->monto) : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-espresso-600">Sin movimientos este día.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
        <section class="card h-fit">
            <div class="card-h"><h2 class="card-t">Por método</h2></div>
            <table class="tabla"><tbody>
                @foreach ($r['por_metodo'] as $m)
                    @if ($m['ingresos'] || $m['egresos'])<tr><td>{{ $m['nombre'] }}</td><td class="num font-semibold">{{ F::pesos($m['ingresos'] - $m['egresos']) }}</td></tr>@endif
                @endforeach
            </tbody></table>
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card"><div class="card-h"><h2 class="card-t">Ventas</h2></div>
            <ul class="divide-y divide-crema-200/60 text-sm">@forelse ($d['ventas'] as $v)<li class="flex justify-between gap-2 px-5 py-2 {{ $v->estado === 'anulada' ? 'line-through opacity-50' : '' }}"><a href="{{ route('ventas.show', $v) }}" class="link">{{ $v->numero }}</a><span class="min-w-0 flex-1 truncate">{{ $v->cliente->nombre }}</span><b class="tabular-nums">{{ F::pesos($v->total) }}</b></li>@empty<li class="px-5 py-4 text-espresso-600">Sin ventas.</li>@endforelse</ul></section>
        <section class="card"><div class="card-h"><h2 class="card-t">Taller</h2></div>
            <ul class="divide-y divide-crema-200/60 text-sm">
                @foreach ($d['recibidas'] as $o)<li class="flex justify-between gap-2 px-5 py-2"><a href="{{ route('ordenes.show', $o) }}" class="link">{{ $o->numero }}</a><span class="min-w-0 flex-1 truncate">{{ $o->maquina->marca }} · {{ $o->cliente->nombre }}</span><span class="badge bg-sky-100 text-sky-800">Recibida</span></li>@endforeach
                @foreach ($d['entregadas'] as $o)<li class="flex justify-between gap-2 px-5 py-2"><a href="{{ route('ordenes.show', $o) }}" class="link">{{ $o->numero }}</a><span class="min-w-0 flex-1 truncate">{{ $o->cliente->nombre }}</span><b class="tabular-nums">{{ F::pesos($o->total) }}</b></li>@endforeach
                @if ($d['recibidas']->isEmpty() && $d['entregadas']->isEmpty())<li class="px-5 py-4 text-espresso-600">Sin movimiento en el taller.</li>@endif
            </ul></section>
        <section class="card"><div class="card-h"><h2 class="card-t">Compras</h2></div>
            <ul class="divide-y divide-crema-200/60 text-sm">@forelse ($d['compras'] as $c)<li class="flex justify-between gap-2 px-5 py-2"><a href="{{ route('compras.show', $c) }}" class="link">{{ $c->numero }}</a><span class="min-w-0 flex-1 truncate">{{ $c->proveedor->nombre }}</span><b class="tabular-nums">{{ F::pesos($c->total) }}</b></li>@empty<li class="px-5 py-4 text-espresso-600">Sin compras.</li>@endforelse</ul></section>
    </div>
</x-layouts.app>
