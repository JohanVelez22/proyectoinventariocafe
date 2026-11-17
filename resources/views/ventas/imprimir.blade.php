@php use App\Support\Formato as F; @endphp
<x-layouts.print :titulo="'Remisión '.$venta->numero">
    <div class="my-4 grid grid-cols-2 gap-2">
        <p><b>Cliente:</b> {{ $venta->cliente->nombre }}<br>{{ $venta->cliente->tipo_documento }} {{ $venta->cliente->documento }} · {{ $venta->cliente->telefono }}</p>
        <p class="text-right"><b>Fecha:</b> {{ $venta->fecha->format('d/m/Y') }}@if ($venta->estado === 'anulada')<br><b>ANULADA</b>@endif</p>
    </div>
    <table class="w-full">
        <thead><tr class="border-b border-black text-left"><th class="py-1">Código</th><th>Descripción</th><th class="text-right">Cant.</th><th class="text-right">Precio</th><th class="text-right">Total</th></tr></thead>
        <tbody>
        @foreach ($venta->items as $i)
            <tr class="border-b border-gray-200"><td class="py-1 font-mono text-xs">{{ $i->producto?->codigo }}</td><td>{{ $i->descripcion }}</td><td class="text-right">{{ F::num($i->cantidad, 2) }}</td><td class="text-right">{{ F::pesos($i->precio_unitario) }}</td><td class="text-right">{{ F::pesos($i->total) }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <div class="mt-3 ml-auto w-64 space-y-1">
        <p class="flex justify-between"><span>Subtotal</span><span>{{ F::pesos($venta->subtotal) }}</span></p>
        @if ($venta->descuento > 0)<p class="flex justify-between"><span>Descuento</span><span>−{{ F::pesos($venta->descuento) }}</span></p>@endif
        <p class="flex justify-between text-base font-bold"><span>Total</span><span>{{ F::pesos($venta->total) }}</span></p>
        <p class="flex justify-between"><span>Pagado</span><span>{{ F::pesos($venta->pagado) }}</span></p>
        <p class="flex justify-between font-semibold"><span>Saldo</span><span>{{ F::pesos($venta->saldo) }}</span></p>
    </div>
    <p class="mt-8 text-xs text-gray-600">Documento interno de remisión. No reemplaza la factura electrónica.</p>
</x-layouts.print>
