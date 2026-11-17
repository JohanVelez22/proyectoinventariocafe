@php use App\Support\Formato as F; @endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8">@include('pdf._estilos')</head>
<body>
@include('pdf._marco', ['documento' => 'Orden de servicio '.$orden->numero])
<table style="margin-bottom:8px"><tr>
    <td class="caja" style="width:48%"><span class="muted">Cliente</span><br><b>{{ $orden->cliente->nombre }}</b><br>{{ $orden->cliente->tipo_documento }} {{ $orden->cliente->documento }} · {{ $orden->cliente->telefono }}</td>
    <td style="width:4%"></td>
    <td class="caja"><span class="muted">Máquina</span><br><b>{{ $orden->maquina->marca }} {{ $orden->maquina->modelo }}</b><br>{{ $orden->maquina->tipo_nombre }} · S/N {{ $orden->maquina->serie ?? '—' }}</td>
</tr></table>
<table style="margin-bottom:8px"><tr>
    <td><span class="muted">Ingreso</span> {{ $orden->fecha_ingreso->format('d/m/Y') }}</td>
    <td><span class="muted">Estado</span> {{ $orden->estado_nombre }}</td>
    <td><span class="muted">Técnico</span> {{ $orden->tecnico?->nombre ?? '—' }}</td>
    <td class="r"><span class="muted">Código de consulta</span> <b style="font-size:11px; letter-spacing:1px">{{ $orden->codigo_consulta }}</b></td>
</tr></table>
<div class="caja"><b>Falla reportada:</b> {{ $orden->falla_reportada }}
    @if ($orden->accesorios_recibidos)<br><b>Accesorios recibidos:</b> {{ $orden->accesorios_recibidos }}@endif
    @if ($orden->diagnostico)<br><b>Diagnóstico:</b> {{ $orden->diagnostico }}@endif
    @if ($orden->trabajo_realizado)<br><b>Trabajo realizado:</b> {{ $orden->trabajo_realizado }}@endif
</div>
@if ($orden->trabajos->isNotEmpty() || $orden->repuestos->isNotEmpty())
    <table class="datos">
        <thead><tr><th>Concepto</th><th class="r">Cant.</th><th class="r">Valor</th><th class="r">Total</th></tr></thead>
        <tbody>
        @foreach ($orden->trabajos as $t)<tr><td>Mano de obra: {{ $t->descripcion }}</td><td class="r">{{ F::num($t->cantidad, 2) }}</td><td class="r">{{ F::pesos($t->valor_unitario) }}</td><td class="r">{{ F::pesos($t->total) }}</td></tr>@endforeach
        @foreach ($orden->repuestos as $r)<tr><td>{{ $r->descripcion }}</td><td class="r">{{ F::num($r->cantidad, 2) }}</td><td class="r">{{ F::pesos($r->precio_unitario) }}</td><td class="r">{{ F::pesos($r->total) }}</td></tr>@endforeach
        </tbody>
    </table>
    <table class="tot" style="width:40%; margin:10px 0 0 auto">
        @if ($orden->descuento > 0)<tr><td>Descuento</td><td class="r">−{{ F::pesos($orden->descuento) }}</td></tr>@endif
        <tr class="grande"><td>Total</td><td class="r">{{ F::pesos($orden->total) }}</td></tr>
        <tr><td>Abonado</td><td class="r">{{ F::pesos($orden->pagado) }}</td></tr>
        <tr><td><b>Saldo</b></td><td class="r"><b>{{ F::pesos($orden->saldo) }}</b></td></tr>
    </table>
@endif
@if ($orden->recomendaciones)<p><b>Recomendaciones:</b> {{ $orden->recomendaciones }}</p>@endif
<p class="muted" style="margin-top:14px">Consulte el estado de su máquina en {{ url('/consulta') }} con el código {{ $orden->codigo_consulta }}. Garantía de {{ $orden->garantia_dias }} días sobre la mano de obra y los repuestos instalados, contados desde la entrega.</p>
<table style="margin-top:40px"><tr>
    <td style="width:45%; border-top:1px solid #2a1b13; text-align:center; padding-top:3px">Firma cliente</td><td></td>
    <td style="width:45%; border-top:1px solid #2a1b13; text-align:center; padding-top:3px">Recibe · {{ $orden->tecnico?->nombre }}</td>
</tr></table>
</body></html>
