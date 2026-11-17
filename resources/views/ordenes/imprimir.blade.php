@php use App\Support\Formato as F; @endphp
<x-layouts.print :titulo="'Orden de servicio '.$orden->numero">
    <div class="my-4 grid grid-cols-2 gap-4">
        <div><p><b>Cliente:</b> {{ $orden->cliente->nombre }}</p><p>{{ $orden->cliente->tipo_documento }} {{ $orden->cliente->documento }} · Tel. {{ $orden->cliente->telefono }}</p></div>
        <div class="text-right"><p><b>Ingreso:</b> {{ $orden->fecha_ingreso->format('d/m/Y') }}</p><p><b>Estado:</b> {{ $orden->estado_nombre }}</p><p><b>Código de consulta:</b> <span class="font-mono text-base font-bold tracking-widest">{{ $orden->codigo_consulta }}</span></p></div>
    </div>
    <p><b>Máquina:</b> {{ $orden->maquina->marca }} {{ $orden->maquina->modelo }} · {{ $orden->maquina->tipo_nombre }} · S/N {{ $orden->maquina->serie ?? '—' }}</p>
    <p><b>Falla reportada:</b> {{ $orden->falla_reportada }}</p>
    @if ($orden->accesorios_recibidos)<p><b>Accesorios recibidos:</b> {{ $orden->accesorios_recibidos }}</p>@endif
    @if ($orden->diagnostico)<p><b>Diagnóstico:</b> {{ $orden->diagnostico }}</p>@endif
    @if ($orden->trabajo_realizado)<p><b>Trabajo realizado:</b> {{ $orden->trabajo_realizado }}</p>@endif

    @if ($orden->trabajos->isNotEmpty() || $orden->repuestos->isNotEmpty())
        <table class="mt-4 w-full">
            <thead><tr class="border-b border-black text-left"><th class="py-1">Concepto</th><th class="text-right">Cant.</th><th class="text-right">Valor</th><th class="text-right">Total</th></tr></thead>
            <tbody>
            @foreach ($orden->trabajos as $t)<tr class="border-b border-gray-200"><td class="py-1">Mano de obra: {{ $t->descripcion }}</td><td class="text-right">{{ F::num($t->cantidad, 2) }}</td><td class="text-right">{{ F::pesos($t->valor_unitario) }}</td><td class="text-right">{{ F::pesos($t->total) }}</td></tr>@endforeach
            @foreach ($orden->repuestos as $r)<tr class="border-b border-gray-200"><td class="py-1">{{ $r->descripcion }}</td><td class="text-right">{{ F::num($r->cantidad, 2) }}</td><td class="text-right">{{ F::pesos($r->precio_unitario) }}</td><td class="text-right">{{ F::pesos($r->total) }}</td></tr>@endforeach
            </tbody>
        </table>
        <div class="mt-3 ml-auto w-64 space-y-1">
            @if ($orden->descuento > 0)<p class="flex justify-between"><span>Descuento</span><span>−{{ F::pesos($orden->descuento) }}</span></p>@endif
            <p class="flex justify-between text-base font-bold"><span>Total</span><span>{{ F::pesos($orden->total) }}</span></p>
            <p class="flex justify-between"><span>Abonado</span><span>{{ F::pesos($orden->pagado) }}</span></p>
            <p class="flex justify-between font-semibold"><span>Saldo</span><span>{{ F::pesos($orden->saldo) }}</span></p>
        </div>
    @endif
    @if ($orden->recomendaciones)<p class="mt-4"><b>Recomendaciones:</b> {{ $orden->recomendaciones }}</p>@endif
    <div class="mt-6 rounded border border-gray-300 p-3 text-xs text-gray-700">
        Consulte el estado de su máquina en {{ url('/consulta') }} con el código {{ $orden->codigo_consulta }}.
        Garantía de {{ $orden->garantia_dias }} días sobre la mano de obra y los repuestos instalados, contados desde la entrega.
    </div>
    <div class="mt-12 grid grid-cols-2 gap-12 text-center text-xs"><p class="border-t border-black pt-1">Firma cliente</p><p class="border-t border-black pt-1">Recibe · {{ $orden->tecnico?->nombre }}</p></div>
</x-layouts.print>
