@props(['pago'])
{{-- Fila de un pago/abono; el administrador puede anularlo indicando el motivo --}}
<li class="px-5 py-2" x-data="{ anular: false }">
    <div class="flex min-h-8 items-center justify-between gap-3 {{ $pago->anulado ? 'opacity-50' : '' }}">
        <span class="text-sm {{ $pago->anulado ? 'line-through' : '' }}">{{ $pago->fecha->format('d/m/Y') }} · {{ \App\Models\Pago::METODOS[$pago->metodo] ?? $pago->metodo }}</span>
        <span class="flex items-center gap-1">
            <b class="tabular-nums {{ $pago->anulado ? 'line-through' : '' }}">{{ \App\Support\Formato::pesos($pago->monto) }}</b>
            @if (! $pago->anulado && auth()->user()->rol === 'admin')
                <button type="button" class="btn-icon" @click="anular = !anular" title="Anular pago" aria-label="Anular pago"><x-icono n="x" class="size-4" /></button>
            @endif
        </span>
    </div>
    @if ($pago->referencia)<p class="text-xs text-espresso-600">{{ $pago->referencia }}</p>@endif
    @if (! $pago->anulado && auth()->user()->rol === 'admin')
        <form x-show="anular" x-cloak method="POST" action="{{ route('pagos.anular', $pago) }}" class="mt-2 flex gap-2"
              data-titulo="¿Anular este pago?" data-confirmar="El saldo pendiente vuelve a subir en {{ \App\Support\Formato::pesos($pago->monto) }}." data-peligro>
            @csrf
            <input name="motivo" class="input-sm min-w-0 flex-1" placeholder="Motivo de la anulación" required>
            <button class="btn-danger btn-sm">Anular</button>
        </form>
    @endif
</li>
