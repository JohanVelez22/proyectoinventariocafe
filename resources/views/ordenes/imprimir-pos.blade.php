@php use App\Support\Formato as F; @endphp
<x-layouts.pos :titulo="'Orden '.$orden->numero">
    <table>
        <tr><td>Ingreso</td><td class="r">{{ $orden->fecha_ingreso->format('d/m/Y') }}</td></tr>
        @if ($orden->fecha_estimada)<tr><td>Entrega est.</td><td class="r">{{ $orden->fecha_estimada->format('d/m/Y') }}</td></tr>@endif
        <tr><td>Estado</td><td class="r">{{ $orden->estado_nombre }}</td></tr>
        <tr><td>Cliente</td><td class="r">{{ \Illuminate\Support\Str::limit($orden->cliente->nombre, 26) }}</td></tr>
        <tr><td>Teléfono</td><td class="r">{{ $orden->cliente->telefono }}</td></tr>
    </table>
    <div class="sep"></div>
    <div class="b">{{ $orden->maquina->marca }} {{ $orden->maquina->modelo }}</div>
    <div class="chico">{{ $orden->maquina->tipo_nombre }} · S/N {{ $orden->maquina->serie ?? '—' }}</div>
    <div class="chico" style="margin-top:3px"><b>Falla:</b> {{ $orden->falla_reportada }}</div>
    @if ($orden->accesorios_recibidos)<div class="chico"><b>Recibe con:</b> {{ $orden->accesorios_recibidos }}</div>@endif
    @if ($orden->diagnostico)<div class="chico"><b>Diagnóstico:</b> {{ $orden->diagnostico }}</div>@endif

    @if ($orden->trabajos->isNotEmpty() || $orden->repuestos->isNotEmpty())
        <div class="sep"></div>
        @foreach ($orden->trabajos as $t)
            <table><tr><td>M.O. {{ $t->descripcion }}</td><td class="r">{{ F::pesos($t->total) }}</td></tr></table>
        @endforeach
        @foreach ($orden->repuestos as $r)
            <div>{{ $r->descripcion }}</div>
            <table><tr><td class="chico">{{ F::num($r->cantidad, 2) }} x {{ F::pesos($r->precio_unitario) }}</td><td class="r">{{ F::pesos($r->total) }}</td></tr></table>
        @endforeach
        <div class="doble"></div>
        <table>
            @if ($orden->descuento > 0)<tr><td>Descuento</td><td class="r">-{{ F::pesos($orden->descuento) }}</td></tr>@endif
            <tr class="b grande"><td>TOTAL</td><td class="r">{{ F::pesos($orden->total) }}</td></tr>
            <tr><td>Abonado</td><td class="r">{{ F::pesos($orden->pagado) }}</td></tr>
            <tr class="b"><td>Saldo</td><td class="r">{{ F::pesos($orden->saldo) }}</td></tr>
        </table>
    @endif
    <div class="sep"></div>
    <div class="c chico">Consulte el estado de su máquina en<br>{{ url('/consulta') }}</div>
    <div class="c b grande" style="letter-spacing:3px; margin-top:2px">{{ $orden->codigo_consulta }}</div>
    <div class="c chico" style="margin-top:3px">Garantía {{ $orden->garantia_dias }} días desde la entrega.</div>
    <div style="margin-top:22px; border-top:1px solid #000" class="c chico">Firma cliente</div>
</x-layouts.pos>
