@php use App\Support\Formato as F; @endphp
<x-layouts.pos :titulo="'Remisión '.$venta->numero">
    <table>
        <tr><td>Fecha</td><td class="r">{{ $venta->fecha->format('d/m/Y') }}</td></tr>
        <tr><td>Cliente</td><td class="r">{{ \Illuminate\Support\Str::limit($venta->cliente->nombre, 26) }}</td></tr>
        @if ($venta->cliente->documento)<tr><td>{{ $venta->cliente->tipo_documento }}</td><td class="r">{{ $venta->cliente->documento }}</td></tr>@endif
        @if ($venta->estado === 'anulada')<tr><td colspan="2" class="c b">*** ANULADA ***</td></tr>@endif
    </table>
    <div class="sep"></div>
    @foreach ($venta->items as $i)
        <div>{{ $i->descripcion }}</div>
        <table><tr>
            <td class="chico">{{ $i->producto?->codigo }} · {{ F::num($i->cantidad, 2) }} x {{ F::pesos($i->precio_unitario) }}</td>
            <td class="r b">{{ F::pesos($i->total) }}</td>
        </tr></table>
    @endforeach
    <div class="doble"></div>
    <table>
        <tr><td>Subtotal</td><td class="r">{{ F::pesos($venta->subtotal) }}</td></tr>
        @if ($venta->descuento > 0)<tr><td>Descuento</td><td class="r">-{{ F::pesos($venta->descuento) }}</td></tr>@endif
        <tr class="b grande"><td>TOTAL</td><td class="r">{{ F::pesos($venta->total) }}</td></tr>
        <tr><td>Pagado</td><td class="r">{{ F::pesos($venta->pagado) }}</td></tr>
        <tr class="b"><td>Saldo</td><td class="r">{{ F::pesos($venta->saldo) }}</td></tr>
    </table>
    <div class="sep"></div>
    <div class="c chico">Documento interno de remisión.<br>No reemplaza la factura electrónica.</div>
</x-layouts.pos>
