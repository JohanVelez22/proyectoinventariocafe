@php use App\Support\Formato as F; $cerrado = $cierre && ! $cierre->abierto; $r = $resumen; @endphp
<x-layouts.app :titulo="'Cierre de caja · '.\Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y')">
    <x-encabezado>
        <form class="flex items-center gap-2"><input type="date" name="fecha" value="{{ $fecha }}" class="input mt-0 w-40" onchange="this.form.submit()" aria-label="Fecha del cierre"></form>
        <a href="{{ route('caja.cierres') }}" class="btn-light btn-sm">Historial de cierres</a>
        <a href="{{ route('caja.index', ['desde' => $fecha, 'hasta' => $fecha]) }}" class="btn-light btn-sm">Movimientos del día</a>
        @if ($cerrado && auth()->user()->rol === 'admin')
            <form method="POST" action="{{ route('caja.reabrir', $cierre) }}" data-titulo="¿Reabrir este día?" data-confirmar="Se podrán registrar y anular movimientos de esa fecha. Luego debe volver a cerrarse.">@csrf<button class="btn-danger btn-sm">Reabrir</button></form>
        @endif
    </x-encabezado>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="card-h"><h2 class="card-t">Resumen por método de pago</h2>
                <span class="badge {{ $cerrado ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ $cerrado ? 'Cerrada' : ($cierre?->abierto ? 'Reabierta' : 'Abierta') }}</span></div>
            <table class="tabla">
                <thead><tr><th>Método</th><th class="num">Ingresos</th><th class="num">Egresos</th><th class="num">Neto</th></tr></thead>
                <tbody>
                @foreach ($r['por_metodo'] as $m)
                    <tr class="{{ $m['ingresos'] == 0 && $m['egresos'] == 0 ? 'text-espresso-600/60' : '' }}">
                        <td>{{ $m['nombre'] }}</td><td class="num">{{ F::pesos($m['ingresos']) }}</td><td class="num">{{ F::pesos($m['egresos']) }}</td><td class="num font-semibold">{{ F::pesos($m['ingresos'] - $m['egresos']) }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="font-semibold"><tr class="border-t border-crema-200"><td class="px-3">Total</td><td class="num px-3">{{ F::pesos($r['ingresos']) }}</td><td class="num px-3">{{ F::pesos($r['egresos']) }}</td><td class="num px-3">{{ F::pesos($r['neto']) }}</td></tr></tfoot>
            </table>
            <div class="border-t border-crema-200 p-5">
                <p class="kpi-l mb-2">{{ F::cuenta($movimientos->count(), 'movimiento', 'movimientos') }} del día</p>
                <ul class="max-h-72 space-y-1 overflow-y-auto text-sm">
                    @foreach ($movimientos as $m)
                        <li class="flex justify-between gap-3 {{ $m->anulado ? 'line-through opacity-50' : '' }}"><span class="min-w-0 truncate">{{ $m->created_at->format('H:i') }} · {{ $m->concepto->nombre }} · {{ $m->descripcion }}</span>
                            <span class="font-semibold tabular-nums {{ $m->tipo === 'ingreso' ? 'text-emerald-700' : 'text-red-700' }}">{{ $m->tipo === 'ingreso' ? '+' : '−' }}{{ F::pesos($m->monto) }}</span></li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Arqueo del efectivo --}}
        <form method="POST" action="{{ route('caja.cerrar') }}" class="card h-fit space-y-4 p-5"
              x-data="{ base: numPesos('{{ $cierre->base_inicial ?? $r['base_inicial'] }}'), contado: '{{ $cierre?->efectivo_contado ?? '' }}', entra: {{ $r['por_metodo']['efectivo']['ingresos'] }}, sale: {{ $r['por_metodo']['efectivo']['egresos'] }},
                       get esperado() { return numPesos(this.base) + this.entra - this.sale }, get dif() { return this.contado === '' ? null : numPesos(this.contado) - this.esperado } }"
              data-titulo="¿Cerrar la caja de este día?" data-confirmar="Después no se podrán registrar ni anular movimientos de esta fecha (salvo que el administrador la reabra).">
            @csrf
            <input type="hidden" name="fecha" value="{{ $fecha }}">
            <h2 class="card-t">Arqueo del efectivo</h2>
            <div><label>Base inicial (efectivo al abrir)</label><input data-pesos type="text" inputmode="decimal" name="base_inicial" x-model="base" class="input" @disabled($cerrado) required></div>
            <dl class="space-y-1 rounded-xl border border-crema-200 p-3 text-sm">
                <div class="flex justify-between"><dt>+ Efectivo recibido</dt><dd class="tabular-nums" x-text="pesos(entra)"></dd></div>
                <div class="flex justify-between"><dt>− Efectivo pagado</dt><dd class="tabular-nums" x-text="pesos(sale)"></dd></div>
                <div class="flex justify-between border-t border-crema-200 pt-1 font-semibold"><dt>= Debe haber en caja</dt><dd class="tabular-nums" x-text="pesos(esperado)"></dd></div>
            </dl>
            <div><label>Efectivo contado</label><input data-pesos type="text" inputmode="decimal" name="efectivo_contado" x-model="contado" class="input" @disabled($cerrado) required></div>
            <p x-show="dif !== null" class="rounded-xl px-3 py-2 text-sm font-semibold"
               :class="Math.abs(dif) < 1 ? 'bg-emerald-500/10 text-emerald-700' : (dif > 0 ? 'bg-amber-500/10 text-amber-800' : 'bg-red-500/10 text-red-700')"
               x-text="Math.abs(dif) < 1 ? 'Cuadra exacto ✓' : (dif > 0 ? 'Sobran ' + pesos(dif) : 'Faltan ' + pesos(-dif))"></p>
            <div><label>Base que queda para mañana</label><input data-pesos type="text" inputmode="decimal" name="base_siguiente" value="{{ $cierre->base_siguiente ?? 0 }}" class="input" @disabled($cerrado) required>
                <p class="mt-1 text-xs text-espresso-600">El resto se consigna o se guarda.</p></div>
            <div><label>Observaciones</label><textarea name="observaciones" rows="2" class="input" @disabled($cerrado) placeholder="Obligatorio si hay diferencia">{{ $cierre?->observaciones }}</textarea></div>
            @if ($cerrado)
                <p class="rounded-xl bg-emerald-500/10 px-3 py-2 text-sm text-emerald-800">Cerrada por {{ $cierre->user?->name }} el {{ $cierre->updated_at->format('d/m/Y H:i') }}. Diferencia: <b>{{ F::pesos($cierre->diferencia) }}</b>.</p>
            @else
                <button class="btn-primary w-full">Cerrar caja</button>
            @endif
        </form>
    </div>
</x-layouts.app>
