@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Ventas">
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_11rem_11rem_auto]">
        <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Número o cliente…">
        <input type="date" name="desde" value="{{ request('desde') }}" class="input mt-0" aria-label="Desde">
        <input type="date" name="hasta" value="{{ request('hasta') }}" class="input mt-0" aria-label="Hasta">
        <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Filtrar</button>
    </form>
    <x-encabezado :texto="F::cuenta($ventas->total(), 'venta', 'ventas')">
        <x-exportar conjunto="ventas" />
        <a href="{{ route('ventas.create') }}" class="btn-primary btn-sm"><x-icono n="mas" class="size-4" /> Venta</a>
    </x-encabezado>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Número</th><th>Fecha</th><th>Cliente</th><th>Lista</th><th class="num">Total</th><th class="num">Saldo</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($ventas as $v)
                <tr>
                    <td><a href="{{ route('ventas.show', $v) }}" class="link">{{ $v->numero }}</a></td>
                    <td>{{ $v->fecha->format('d/m/Y') }}</td>
                    <td>{{ $v->cliente->nombre }}</td>
                    <td class="text-xs">{{ $v->listaPrecio->nombre }}</td>
                    <td class="num font-semibold">{{ F::pesos($v->total) }}</td>
                    <td class="num {{ $v->saldo > 0 ? 'text-red-700' : 'text-espresso-600' }}">{{ F::pesos($v->saldo) }}</td>
                    <td><x-estado :estado="$v->estado" /></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-espresso-600">Sin ventas.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $ventas->links() }}</div>
</x-layouts.app>
