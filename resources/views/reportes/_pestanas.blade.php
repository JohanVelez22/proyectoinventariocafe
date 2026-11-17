{{-- Pestañas de reportes + atajos de periodo --}}
@php
    // Orden: Diario → Acumulado → Por operaciones; cada uno con su color (azul, cobre, violeta)
    $pestanas = [
        ['reportes.diario', 'Diario', 'Todo lo de un día', 'azul', 'calendario'],
        ['reportes', 'Acumulado', 'Cómo va la empresa en un periodo', 'cobre', 'reporte'],
        ['reportes.operaciones', 'Por operaciones', 'Listado por tipo', 'violeta', 'lista'],
    ];
    $hoy = now();
    $atajos = [
        'Hoy' => [$hoy->toDateString(), $hoy->toDateString()],
        'Esta semana' => [$hoy->copy()->startOfWeek()->toDateString(), $hoy->toDateString()],
        'Este mes' => [$hoy->copy()->startOfMonth()->toDateString(), $hoy->toDateString()],
        'Mes anterior' => [$hoy->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), $hoy->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
        'Este año' => [$hoy->copy()->startOfYear()->toDateString(), $hoy->toDateString()],
    ];
@endphp
<nav class="card mb-4 flex flex-wrap gap-1 p-1.5" aria-label="Tipo de reporte">
    @foreach ($pestanas as [$ruta, $texto, $ayuda, $tono, $icono])
        <a href="{{ route($ruta) }}" title="{{ $ayuda }}" data-tono-pestana="{{ $tono }}"
           class="pestana-reporte flex h-10 flex-1 items-center justify-center gap-2 rounded-lg px-3 text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs($ruta) ? 'activa' : '' }}">
            <x-icono :n="$icono" class="size-4" /> {{ $texto }}
        </a>
    @endforeach
</nav>
@isset($conAtajos)
    <div class="mb-3 flex flex-wrap gap-1.5">
        @foreach ($atajos as $nombre => [$d, $h])
            <a href="{{ request()->fullUrlWithQuery(['desde' => $d, 'hasta' => $h, 'page' => null]) }}"
               class="badge h-7 px-3 {{ request('desde', now()->startOfMonth()->toDateString()) === $d && request('hasta', now()->toDateString()) === $h ? 'bg-cobre-600 text-white' : 'border border-crema-300 text-espresso-700 hover:border-cobre-500/60' }}">{{ $nombre }}</a>
        @endforeach
    </div>
@endisset
