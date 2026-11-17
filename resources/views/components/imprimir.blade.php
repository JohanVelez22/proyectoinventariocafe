@props(['url'])
{{-- Botón dividido: imprime en el formato predeterminado y la flecha permite elegir POS 80 mm o estándar --}}
@php
    $activo = \App\Models\Configuracion::valor('formato_impresion') === 'pos' ? 'pos' : 'estandar';
    $con = fn ($f) => $url.(str_contains($url, '?') ? '&' : '?').'formato='.$f;
@endphp
<div class="relative inline-flex" x-data="{ abierto: false }" @click.outside="abierto=false" @keydown.escape="abierto=false">
    <a href="{{ $con($activo) }}" target="_blank" rel="noopener" class="btn-light btn-sm rounded-r-none border-r-0"
       title="Imprimir en {{ $activo === 'pos' ? 'tirilla POS 80 mm' : 'formato estándar (carta)' }}">
        <x-icono :n="$activo === 'pos' ? 'tirilla' : 'imprimir'" class="size-4" /> Imprimir
    </a>
    <button type="button" class="btn-light btn-sm rounded-l-none px-2" @click="abierto=!abierto" :aria-expanded="abierto" aria-label="Elegir formato de impresión">
        <svg class="size-3 opacity-60 transition" :class="abierto && 'rotate-180'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m6 9 6 6 6-6"/></svg>
    </button>
    <div x-show="abierto" x-cloak x-transition.opacity.duration.150ms class="menu-flotante top-10 right-0 w-60">
        @foreach (['pos' => ['tirilla', 'Tirilla POS (80 mm)', 'Impresora térmica'], 'estandar' => ['imprimir', 'Estándar (carta)', 'Impresora de hojas']] as $f => [$icono, $texto, $ayuda])
            <a href="{{ $con($f) }}" target="_blank" rel="noopener" class="menu-item" @click="abierto=false">
                <x-icono :n="$icono" class="size-4" />
                <span class="min-w-0 flex-1"><span class="block font-medium">{{ $texto }}</span><span class="block text-xs text-espresso-600">{{ $ayuda }}</span></span>
                @if ($f === $activo)<span class="badge bg-cobre-500/10 text-cobre-700">Activo</span>@endif
            </a>
        @endforeach
    </div>
</div>
