{{--
    Guía de pasos de un proceso (compras, importaciones).
    <x-pasos :pasos="['Datos de la factura', 'Artículos', 'Recibir mercancía']" :actual="1" />
    Cada paso puede ser [titulo, detalle].
--}}
@props(['pasos' => [], 'actual' => 1])
<ol {{ $attributes->merge(['class' => 'mb-4 grid gap-2 sm:grid-flow-col sm:auto-cols-fr']) }} aria-label="Pasos">
    @foreach ($pasos as $i => $paso)
        @php
            [$titulo, $detalle] = is_array($paso) ? $paso + [1 => null] : [$paso, null];
            $n = $i + 1;
            $estado = $n < $actual ? 'hecho' : ($n === $actual ? 'actual' : 'pendiente');
        @endphp
        <li @if ($estado === 'actual') aria-current="step" @endif
            class="flex items-center gap-3 rounded-xl border px-3 py-2 {{ $estado === 'actual' ? 'border-cobre-500/60 bg-cobre-500/10' : 'border-crema-200 bg-white/40 dark:bg-white/[0.02]' }}">
            <span class="grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold {{ $estado === 'actual' ? 'bg-cobre-600 text-white' : ($estado === 'hecho' ? 'bg-emerald-600 text-white' : 'bg-crema-200 text-espresso-700') }}">
                @if ($estado === 'hecho')<svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>@else{{ $n }}@endif
            </span>
            <span class="min-w-0 leading-tight">
                <span class="block text-sm font-semibold {{ $estado === 'pendiente' ? 'text-espresso-600' : 'text-espresso-900' }}">{{ $titulo }}</span>
                @if ($detalle)<span class="block text-xs text-espresso-600">{{ $detalle }}</span>@endif
            </span>
        </li>
    @endforeach
</ol>
