@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Importaciones y compras">
    <div class="mb-4 flex items-center gap-3">
        <p class="text-sm text-espresso-600">Cada importación costea sus repuestos con la fórmula del Excel y, al recibirse, entra el stock.</p>
        <a href="{{ route('importaciones.create') }}" class="btn-primary btn-sm ml-auto">+ Importación</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Número</th><th>Fecha</th><th>Proveedor</th><th>Factura</th><th class="num">Líneas</th><th class="num">Unidades</th><th class="num">TRM</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($importaciones as $i)
                <tr>
                    <td><a href="{{ route('importaciones.show', $i) }}" class="link">{{ $i->numero }}</a></td>
                    <td>{{ $i->fecha->format('d/m/Y') }}</td>
                    <td>{{ $i->proveedor->nombre }}</td>
                    <td>{{ $i->factura_proveedor }}</td>
                    <td class="num">{{ $i->items_count }}</td>
                    <td class="num">{{ F::num($i->unidades, 2) }}</td>
                    <td class="num">{{ F::num($i->trm, 2) }} {{ $i->moneda }}</td>
                    <td><x-estado :estado="$i->estado === 'recibida' ? 'recibida_imp' : $i->estado" /></td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-8 text-center text-espresso-600">Aún no hay importaciones.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $importaciones->links() }}</div>
</x-layouts.app>
