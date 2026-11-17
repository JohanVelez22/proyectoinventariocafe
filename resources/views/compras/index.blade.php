@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Compras nacionales">
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_14rem_auto]">
        <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Número, factura o proveedor…">
        <select name="estado" class="input mt-0"><option value="">Todos los estados</option>@foreach (['borrador' => 'Borrador', 'recibida' => 'Recibida', 'anulada' => 'Anulada'] as $k => $v)<option value="{{ $k }}" @selected(request('estado') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Filtrar</button>
    </form>
    <x-encabezado :texto="F::cuenta($compras->total(), 'compra', 'compras').' · repuestos comprados en Colombia, en pesos'">
        <a href="{{ route('compras.create') }}" class="btn-primary btn-sm"><x-icono n="mas" class="size-4" /> Compra</a>
    </x-encabezado>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Número</th><th>Fecha</th><th>Proveedor</th><th>Factura</th><th>Pago</th><th class="num">Líneas</th><th class="num">Total</th><th class="num">Por pagar</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($compras as $c)
                <tr>
                    <td><a href="{{ route('compras.show', $c) }}" class="link">{{ $c->numero }}</a></td>
                    <td>{{ $c->fecha->format('d/m/Y') }}</td>
                    <td>{{ $c->proveedor->nombre }}</td>
                    <td>{{ $c->factura_proveedor }}</td>
                    <td>{{ $c->forma_pago === 'credito' ? 'Crédito' : 'Contado' }}</td>
                    <td class="num">{{ $c->items_count }}</td>
                    <td class="num font-semibold">{{ F::pesos($c->total) }}</td>
                    <td class="num {{ $c->saldo > 0 ? 'text-red-700' : 'text-espresso-600' }}">{{ F::pesos($c->saldo) }}</td>
                    <td><x-estado :estado="$c->estado === 'recibida' ? 'recibida_imp' : $c->estado" /></td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-10 text-center text-espresso-600">Aún no hay compras.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $compras->links() }}</div>
</x-layouts.app>
