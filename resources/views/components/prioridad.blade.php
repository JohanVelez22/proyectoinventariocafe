@props(['valor' => 'normal'])
@php
    [$clase, $texto, $icono] = [
        'alta' => ['bg-red-100 text-red-700', 'Alta', '▲'],
        'baja' => ['bg-sky-100 text-sky-800', 'Baja', '▼'],
    ][$valor] ?? ['bg-slate-100 text-slate-700', 'Normal', '●'];
@endphp
<span {{ $attributes->merge(['class' => "badge gap-1 $clase"]) }} title="Prioridad {{ mb_strtolower($texto) }}"><span class="text-[9px] leading-none" aria-hidden="true">{{ $icono }}</span>{{ $texto }}</span>
