@php
    use App\Models\Evento;
    use App\Support\Auditoria;
    use Illuminate\Support\Carbon;
    $porRegistro = request()->filled('modulo') && ctype_digit((string) request('registro'));
    $grupos = [
        'Cambios' => ['creado', 'actualizado', 'estado', 'eliminado'],
        'Anulaciones' => ['anulado', 'cancelado'],
        'Sesiones' => ['login', 'logout', 'login_fallido'],
        'Caja y sistema' => ['cerrado', 'reabierto', 'respaldo', 'restaurado', 'sistema'],
    ];
@endphp
<x-layouts.app titulo="Eventos">
    @if ($porRegistro)
        <div class="card mb-4 flex flex-wrap items-center justify-between gap-3 p-4">
            <p class="text-sm"><span class="text-espresso-600">Historial completo de</span>
                <b>{{ Auditoria::MODULOS[request('modulo')] ?? request('modulo') }}</b>
                @if ($eventos->first()?->referencia)<span class="font-mono text-xs"> · {{ $eventos->first()->referencia }}</span>@endif</p>
            <div class="flex gap-2">
                @if ($enlace = Auditoria::enlace(request('modulo'), (int) request('registro')))<a href="{{ $enlace }}" class="btn-light btn-sm">Abrir el registro</a>@endif
                <a href="{{ route('eventos.index') }}" class="btn-light btn-sm"><x-icono n="x" class="size-4" /> Quitar filtro</a>
            </div>
        </div>
    @else
        {{-- Resumen del periodo: un clic filtra por ese tipo --}}
        <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($grupos as $titulo => $acciones)
                @php $n = collect($acciones)->sum(fn ($a) => $resumen[$a] ?? 0); @endphp
                <div class="kpi" data-tono="{{ ['Cambios' => 'azul', 'Anulaciones' => 'rojo', 'Sesiones' => 'verde', 'Caja y sistema' => 'cobre'][$titulo] }}">
                    <p class="kpi-l">{{ $titulo }}</p>
                    <p class="kpi-v">{{ number_format($n, 0, ',', '.') }}</p>
                    <p class="kpi-s flex flex-wrap gap-x-2">
                        @foreach ($acciones as $a)@if ($resumen[$a] ?? 0)<a class="link" href="{{ request()->fullUrlWithQuery(['accion' => $a, 'page' => null]) }}">{{ Evento::ACCIONES[$a][0] }} {{ $resumen[$a] }}</a>@endif @endforeach
                        @if (! $n)<span>Sin registros en el periodo</span>@endif
                    </p>
                </div>
            @endforeach
        </div>

        <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-[minmax(0,1.3fr)_repeat(3,minmax(0,1fr))_9rem_9rem_auto]">
            <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Buscar: V-104, código, correo, IP…" aria-label="Buscar">
            <select name="accion" class="input mt-0" aria-label="Acción">
                <option value="">Todas las acciones</option>
                @foreach ($grupos as $titulo => $acciones)
                    <optgroup label="{{ $titulo }}">@foreach ($acciones as $a)<option value="{{ $a }}" @selected(request('accion') === $a)>{{ Evento::ACCIONES[$a][0] }}</option>@endforeach</optgroup>
                @endforeach
            </select>
            <select name="modulo" class="input mt-0" aria-label="Módulo">
                <option value="">Todos los módulos</option>
                @foreach (collect(Auditoria::MODULOS)->sort() as $k => $v)<option value="{{ $k }}" @selected(request('modulo') === $k)>{{ $v }}</option>@endforeach
            </select>
            <select name="usuario" class="input mt-0" aria-label="Usuario">
                <option value="">Todos los usuarios</option>
                @foreach ($usuarios as $u)<option value="{{ $u->id }}" @selected(request('usuario') == $u->id)>{{ $u->name }}</option>@endforeach
            </select>
            <input type="date" name="desde" value="{{ $desde }}" class="input mt-0" aria-label="Desde">
            <input type="date" name="hasta" value="{{ $hasta }}" class="input mt-0" aria-label="Hasta">
            <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Filtrar</button>
        </form>
    @endif

    <x-encabezado :texto="\App\Support\Formato::cuenta($eventos->total(), 'evento', 'eventos').($porRegistro ? '' : ' · del '.Carbon::parse($desde)->format('d/m/Y').' al '.Carbon::parse($hasta)->format('d/m/Y'))">
        <x-exportar conjunto="eventos" :params="$porRegistro ? [] : ['desde' => $desde, 'hasta' => $hasta]" />
    </x-encabezado>

    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Acción</th><th>Qué pasó</th><th>Equipo</th><th></th></tr></thead>
            <tbody>
            @forelse ($eventos as $e)
                <tr>
                    <td class="whitespace-nowrap">{{ $e->created_at->format('d/m/Y') }}<p class="text-xs text-espresso-600">{{ $e->created_at->format('h:i:s a') }}</p></td>
                    <td class="whitespace-nowrap">
                        @if ($e->user)<x-persona :modelo="$e->user" />
                        @else<span class="inline-flex items-center gap-2"><x-avatar :nombre="$e->usuario_nombre ?? 'Sistema'" tam="size-7" class="text-xs" /> {{ $e->usuario_nombre ?? 'Sistema' }}</span>@endif
                    </td>
                    <td class="whitespace-nowrap"><span class="badge {{ $e->accion_clase }}">{{ $e->accion_nombre }}</span><p class="mt-1 text-xs text-espresso-600">{{ $e->modulo_nombre }}</p></td>
                    <td class="min-w-64">
                        <a href="{{ route('eventos.show', $e) }}" class="font-medium hover:underline">{{ $e->descripcion }}</a>
                        @if ($e->despues || $e->antes)
                            <p class="mt-0.5 line-clamp-1 text-xs text-espresso-600">
                                @foreach (array_slice(array_keys(($e->despues ?? []) + ($e->antes ?? [])), 0, 4) as $campo){{ Auditoria::etiqueta($campo) }}{{ ! $loop->last ? ' · ' : '' }}@endforeach
                            </p>
                        @endif
                    </td>
                    <td class="text-xs whitespace-nowrap">
                        @if ($e->dispositivo)<span class="inline-flex items-center gap-1">{{ $e->es_movil ? '📱' : '💻' }} {{ $e->dispositivo }}</span>@endif
                        <p class="font-mono text-espresso-600">{{ $e->ip }}</p>
                    </td>
                    <td class="text-right"><a href="{{ route('eventos.show', $e) }}" class="btn-light btn-sm">Detalle</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-espresso-600">No hay eventos con estos filtros.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $eventos->links() }}</div>
    <p class="mt-3 text-xs text-espresso-600">El registro es de solo lectura: nadie puede editarlo ni borrarlo desde el sistema. Se incluye en los respaldos.</p>
</x-layouts.app>
