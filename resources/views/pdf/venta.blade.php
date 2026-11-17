@php use App\Support\Formato as F; @endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8">@include('pdf._estilos')</head>
<body>
@include('pdf._marco', ['documento' => 'Remisión '.$venta->numero])
<table style="margin-bottom:8px"><tr>
    <td class="caja" style="width:60%"><b>{{ $venta->cliente->nombre }}</b><br>{{ $venta->cliente->tipo_documento }} {{ $venta->cliente->documento }} · {{ $venta->cliente->telefono }}<br><span class="muted">{{ $venta->cliente->direccion }} {{ $venta->cliente->ciudad }}</span></td>
    <td style="width:4%"></td>
    <td class="caja"><span class="muted">Fecha</span> {{ $venta->fecha->format('d/m/Y') }}<br><span class="muted">Lista</span> {{ $venta->listaPrecio->nombre }}@if ($venta->estado === 'anulada')<br><b style="color:#b91c1c">ANULADA</b>@endif</td>
</tr></table>
<table class="datos">
    <thead><tr><th>Código</th><th>Descripción</th><th class="r">Cant.</th><th class="r">Precio</th><th class="r">Total</th></tr></thead>
    <tbody>
    @foreach ($venta->items as $i)
        <tr><td>{{ $i->producto?->codigo }}</td><td>{{ $i->descripcion }}</td><td class="r">{{ F::num($i->cantidad, 2) }}</td><td class="r">{{ F::pesos($i->precio_unitario) }}</td><td class="r">{{ F::pesos($i->total) }}</td></tr>
    @endforeach
    </tbody>
</table>
<table class="tot" style="width:40%; margin:10px 0 0 auto">
    <tr><td>Subtotal</td><td class="r">{{ F::pesos($venta->subtotal) }}</td></tr>
    @if ($venta->descuento > 0)<tr><td>Descuento</td><td class="r">−{{ F::pesos($venta->descuento) }}</td></tr>@endif
    <tr class="grande"><td>Total</td><td class="r">{{ F::pesos($venta->total) }}</td></tr>
    <tr><td>Pagado</td><td class="r">{{ F::pesos($venta->pagado) }}</td></tr>
    <tr><td><b>Saldo</b></td><td class="r"><b>{{ F::pesos($venta->saldo) }}</b></td></tr>
</table>
<p class="muted" style="margin-top:24px">Documento interno de remisión. No reemplaza la factura electrónica.</p>
</body></html>
