{{-- Pestañas de reportes + atajos de periodo --}}
@php
    $pestanas = [['reportes', 'Acumulado', 'Cómo va la empresa en un periodo'], ['reportes.diario', 'Diario', 'Todo lo de un día'], ['reportes.operaciones', 'Por operaciones', 'Listado por tipo']];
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
    @foreach ($pestanas as [$ruta, $texto, $ayuda])
        <a href="{{ route($ruta) }}" title="{{ $ayuda }}" class="flex h-9 flex-1 items-center justify-center rounded-lg px-4 text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs($ruta) ? 'bg-cobre-600 text-white shadow-sm' : 'text-espresso-700 hover:bg-cobre-500/10' }}">{{ $texto }}</a>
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
