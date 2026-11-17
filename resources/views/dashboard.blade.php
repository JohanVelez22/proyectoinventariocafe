@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Panel">
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="kpi"><p class="kpi-l">Ventas del mes</p><p class="kpi-v">{{ F::pesos($kpi['ventas_mes']) }}</p><p class="mt-1 text-xs text-espresso-600">Utilidad bruta {{ F::pesos($kpi['utilidad_mes']) }}</p></div>
        <div class="kpi"><p class="kpi-l">Taller entregado (mes)</p><p class="kpi-v">{{ F::pesos($kpi['taller_mes']) }}</p><p class="mt-1 text-xs text-espresso-600">{{ $kpi['ordenes_abiertas'] }} órdenes abiertas</p></div>
        <div class="kpi"><p class="kpi-l">Valor del inventario</p><p class="kpi-v">{{ F::pesos($kpi['valor_inventario']) }}</p><p class="mt-1 text-xs text-espresso-600">{{ $kpi['referencias'] }} referencias al costo</p></div>
        <a href="{{ route('productos.index', ['estado' => 'bajo']) }}" class="kpi block hover:border-cobre-500">
            <p class="kpi-l">Stock bajo</p>
            <p class="kpi-v {{ $kpi['stock_bajo'] > 0 ? 'text-red-700' : '' }}">{{ $kpi['stock_bajo'] }}</p>
            <p class="mt-1 text-xs text-espresso-600">referencias en o bajo el mínimo</p>
        </a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="card-h"><h2 class="card-t">Órdenes en el taller</h2><a href="{{ route('ordenes.index') }}" class="link text-sm">Ver todas</a></div>
            <div class="flex flex-wrap gap-2 border-b border-crema-100 px-5 py-3">
                @foreach (\App\Models\OrdenServicio::ESTADOS as $k => $v)
                    @if (($porEstado[$k] ?? 0) > 0)
                        <a href="{{ route('ordenes.index', ['estado' => $k]) }}"><x-estado :estado="$k" />&nbsp;<span class="text-xs font-semibold">{{ $porEstado[$k] }}</span></a>
                    @endif
                @endforeach
            </div>
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th>Orden</th><th>Cliente / máquina</th><th>Técnico</th><th>Estado</th><th class="num">Ingreso</th></tr></thead>
                    <tbody>
                    @forelse ($ordenes as $o)
                        <tr>
                            <td><a class="link" href="{{ route('ordenes.show', $o) }}">{{ $o->numero }}</a>@if ($o->prioridad === 'alta')<span class="badge ml-1 bg-red-100 text-red-700">Alta</span>@endif</td>
                            <td><p class="font-medium">{{ $o->cliente->nombre }}</p><p class="text-xs text-espresso-600">{{ $o->maquina->marca }} {{ $o->maquina->modelo }}</p></td>
                            <td>{{ $o->tecnico?->nombre ?? '—' }}</td>
                            <td><x-estado :estado="$o->estado" /></td>
                            <td class="num">{{ $o->fecha_ingreso->format('d/m') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-espresso-600">No hay órdenes abiertas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="space-y-6">
            <section class="card">
                <div class="card-h"><h2 class="card-t">Reponer pronto</h2><a href="{{ route('productos.index', ['estado' => 'bajo']) }}" class="link text-sm">Todos</a></div>
                <ul class="divide-y divide-crema-100 text-sm">
                    @forelse ($stockBajo as $p)
                        <li class="flex items-center justify-between gap-3 px-5 py-2">
                            <a href="{{ route('productos.show', $p) }}" class="min-w-0"><p class="truncate font-medium">{{ $p->descripcion }}</p><p class="font-mono text-xs text-espresso-600">{{ $p->codigo }}</p></a>
                            <span class="badge {{ $p->stock <= 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">{{ F::num($p->stock, 2) }} / {{ F::num($p->stock_minimo, 2) }}</span>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-espresso-600">Todo el inventario está sobre el mínimo.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card">
                <div class="card-h"><h2 class="card-t">Mantenimientos preventivos</h2><a href="{{ route('maquinas.index', ['preventivo' => 1]) }}" class="link text-sm">Próximos 30 días</a></div>
                <ul class="divide-y divide-crema-100 text-sm">
                    @forelse ($preventivos as $m)
                        <li class="flex items-center justify-between gap-3 px-5 py-2">
                            <a href="{{ route('maquinas.show', $m) }}" class="min-w-0"><p class="truncate font-medium">{{ $m->marca }} {{ $m->modelo }}</p><p class="truncate text-xs text-espresso-600">{{ $m->cliente->nombre }}</p></a>
                            <span class="badge {{ $m->proximo_mantenimiento->isPast() ? 'bg-red-100 text-red-700' : 'bg-sky-100 text-sky-800' }}">{{ $m->proximo_mantenimiento->format('d/m/Y') }}</span>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-espresso-600">Sin mantenimientos en los próximos 15 días.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-layouts.app>
