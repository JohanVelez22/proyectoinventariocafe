@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Órdenes de servicio">
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_14rem_14rem_auto]">
        <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Número, cliente, marca o serie…">
        <select name="estado" class="input mt-0">
            <option value="abiertas">Abiertas</option>
            <option value="todas" @selected(request('estado') === 'todas')>Todas</option>
            @foreach (\App\Models\OrdenServicio::ESTADOS as $k => $v)<option value="{{ $k }}" @selected(request('estado') === $k)>{{ $v }}</option>@endforeach
        </select>
        <select name="tecnico" class="input mt-0">
            <option value="">Todos los técnicos</option>
            @foreach ($tecnicos as $t)<option value="{{ $t->id }}" @selected(request('tecnico') == $t->id)>{{ $t->nombre }}</option>@endforeach
        </select>
        <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Filtrar</button>
    </form>
    <x-encabezado :texto="F::cuenta($ordenes->total(), 'orden', 'órdenes')">
        <x-exportar conjunto="ordenes" />
        <a href="{{ route('ordenes.create') }}" class="btn-primary btn-sm"><x-icono n="mas" class="size-4" /> Orden</a>
    </x-encabezado>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Orden</th><th>Ingreso</th><th>Cliente</th><th>Máquina</th><th>Técnico</th><th>Prioridad</th><th>Estado</th><th class="num">Total</th><th class="num">Saldo</th></tr></thead>
            <tbody>
            @forelse ($ordenes as $o)
                <tr>
                    <td><span class="inline-flex items-center gap-2 whitespace-nowrap"><a href="{{ route('ordenes.show', $o) }}" class="link">{{ $o->numero }}</a>@if ($o->orden_garantia_de_id)<span class="badge bg-violet-100 text-violet-800">Garantía</span>@endif</span></td>
                    <td>{{ $o->fecha_ingreso->format('d/m/Y') }}</td>
                    <td>{{ $o->cliente->nombre }}</td>
                    <td>{{ $o->maquina->marca }} {{ $o->maquina->modelo }}<p class="text-xs text-espresso-600">{{ $o->maquina->serie }}</p></td>
                    <td><x-persona :modelo="$o->tecnico" /></td>
                    <td><x-prioridad :valor="$o->prioridad" /></td>
                    <td><x-estado :estado="$o->estado" /></td>
                    <td class="num">{{ F::pesos($o->total) }}</td>
                    <td class="num {{ $o->saldo > 0 ? 'text-red-700' : 'text-espresso-600' }}">{{ F::pesos($o->saldo) }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-8 text-center text-espresso-600">No hay órdenes con ese filtro.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $ordenes->links() }}</div>
</x-layouts.app>
