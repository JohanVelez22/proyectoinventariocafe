@props(['conjunto', 'params' => []])
{{-- Menú "Exportar" con Excel y PDF; conserva los filtros que el usuario tiene en pantalla --}}
@php $q = array_filter(array_merge(request()->except('page'), $params), fn ($v) => $v !== null && $v !== ''); @endphp
<div class="relative" x-data="{ abierto: false }" @click.outside="abierto=false" @keydown.escape="abierto=false">
    <button type="button" class="btn-light btn-sm" @click="abierto=!abierto" :aria-expanded="abierto">
        <x-icono n="descargar" class="size-4" /> Exportar
        <svg class="size-3 opacity-60 transition" :class="abierto && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <div x-show="abierto" x-cloak x-transition.opacity.duration.150ms class="menu-flotante top-10 right-0 w-48">
        <a href="{{ route('exportar', ['conjunto' => $conjunto, 'formato' => 'excel'] + $q) }}" class="menu-item"><x-icono n="excel" class="size-4 text-emerald-700" /> Excel (.xlsx)</a>
        <a href="{{ route('exportar', ['conjunto' => $conjunto, 'formato' => 'pdf'] + $q) }}" class="menu-item"><x-icono n="pdf" class="size-4 text-red-600" /> PDF</a>
    </div>
</div>
