<x-layouts.app titulo="Máquinas de clientes">
    <form class="card mb-4 grid items-center gap-3 p-4 sm:grid-cols-[1fr_auto_auto]">
        <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Marca, modelo, serie o cliente…">
        <label class="flex h-[42px] items-center gap-2 px-1 font-normal"><input type="checkbox" name="preventivo" value="1" @checked(request('preventivo'))> Preventivo en 30 días</label>
        <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Filtrar</button>
    </form>
    <x-encabezado :texto="\App\Support\Formato::cuenta($maquinas->total(), 'máquina', 'máquinas')">
        <x-exportar conjunto="maquinas" />
        <a href="{{ route('maquinas.create') }}" class="btn-primary btn-sm"><x-icono n="mas" class="size-4" /> Máquina</a>
    </x-encabezado>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Máquina</th><th>Tipo</th><th>Serie</th><th>Cliente</th><th class="num">Órdenes</th><th>Próx. mantenimiento</th></tr></thead>
            <tbody>
            @forelse ($maquinas as $m)
                <tr>
                    <td><a href="{{ route('maquinas.show', $m) }}" class="link">{{ $m->marca }} {{ $m->modelo }}</a></td>
                    <td>{{ $m->tipo_nombre }}</td>
                    <td class="font-mono text-xs">{{ $m->serie ?? '—' }}</td>
                    <td>{{ $m->cliente->nombre }}</td>
                    <td class="num">{{ $m->ordenes_count }}</td>
                    <td>@if ($m->proximo_mantenimiento)<span class="badge {{ $m->proximo_mantenimiento->isPast() ? 'bg-red-100 text-red-700' : 'bg-sky-100 text-sky-800' }}">{{ $m->proximo_mantenimiento->format('d/m/Y') }}</span>@else — @endif</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-espresso-600">No hay máquinas registradas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $maquinas->links() }}</div>
</x-layouts.app>
