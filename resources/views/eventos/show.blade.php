@php use App\Support\Auditoria; @endphp
<x-layouts.app :titulo="'Evento #'.$evento->id">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('eventos.index') }}" class="btn-light btn-sm"><x-icono n="flecha" class="size-4" /> Volver</a>
        @if ($enlace)<a href="{{ $enlace }}" class="btn-light btn-sm">Abrir {{ mb_strtolower($evento->modulo_nombre) }}</a>@endif
        @if ($historial > 1)<a href="{{ route('eventos.index', ['modulo' => $evento->modulo, 'registro' => $evento->registro_id]) }}" class="btn-light btn-sm"><x-icono n="lista" class="size-4" /> Historial completo ({{ $historial }})</a>@endif
    </div>

    <div class="grid gap-6 lg:grid-cols-[22rem_1fr]">
        <section class="card p-5">
            <span class="badge {{ $evento->accion_clase }}">{{ $evento->accion_nombre }}</span>
            <h2 class="mt-3 text-lg font-semibold text-espresso-950">{{ $evento->descripcion }}</h2>
            <dl class="mt-5 space-y-3 text-sm">
                <div><dt class="kpi-l">Cuándo</dt><dd>{{ $evento->created_at->translatedFormat('l j \d\e F \d\e Y') }}<span class="text-espresso-600"> · {{ $evento->created_at->format('h:i:s a') }}</span></dd></div>
                <div><dt class="kpi-l">Quién</dt><dd class="mt-1">
                    @if ($evento->user)<x-persona :modelo="$evento->user" tam="size-8" />
                    @else{{ $evento->usuario_nombre ?? 'Sistema' }}@endif
                    @if ($evento->user && $evento->user->name !== $evento->usuario_nombre && $evento->usuario_nombre)<p class="text-xs text-espresso-600">En ese momento: {{ $evento->usuario_nombre }}</p>@endif
                </dd></div>
                <div><dt class="kpi-l">Módulo</dt><dd>{{ $evento->modulo_nombre }}@if ($evento->referencia)<span class="block font-mono text-xs text-espresso-600">{{ $evento->referencia }}</span>@endif</dd></div>
                <div><dt class="kpi-l">Desde dónde</dt><dd>{{ $evento->dispositivo ?? '—' }}<span class="block font-mono text-xs text-espresso-600">IP {{ $evento->ip ?? '—' }}</span></dd></div>
            </dl>
        </section>

        <section class="card min-w-0">
            <div class="card-h"><h2 class="card-t">{{ $evento->antes && $evento->despues ? 'Qué cambió' : ($evento->antes ? 'Datos que tenía' : 'Datos registrados') }}</h2></div>
            @if ($campos->isEmpty())
                <p class="px-5 py-8 text-center text-sm text-espresso-600">Este evento no guarda valores: la descripción lo dice todo.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="tabla">
                        <thead><tr><th>Campo</th>@if ($evento->antes && $evento->despues)<th>Antes</th><th>Después</th>@else<th>Valor</th>@endif</tr></thead>
                        <tbody>
                        @foreach ($campos as $campo)
                            <tr>
                                <td class="font-medium whitespace-nowrap">{{ Auditoria::etiqueta($campo) }}</td>
                                @if ($evento->antes && $evento->despues)
                                    <td class="text-red-700"><span class="line-through decoration-red-400/60">{{ Auditoria::valor($campo, $evento->antes[$campo] ?? null) }}</span></td>
                                    <td class="font-medium text-emerald-700">{{ Auditoria::valor($campo, $evento->despues[$campo] ?? null) }}</td>
                                @else
                                    <td>{{ Auditoria::valor($campo, ($evento->despues ?? $evento->antes)[$campo] ?? null) }}</td>
                                @endif
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
