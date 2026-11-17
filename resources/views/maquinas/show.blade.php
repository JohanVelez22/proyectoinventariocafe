@php use App\Support\Formato as F; @endphp
<x-layouts.app :titulo="$maquina->marca.' '.$maquina->modelo">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('maquinas.index') }}" class="link text-sm">← Máquinas</a>
        <div class="acciones-encabezado ml-auto flex flex-wrap justify-end gap-2">
            <a href="{{ route('maquinas.edit', $maquina) }}" class="btn-light btn-sm">Editar</a>
            <a href="{{ route('ordenes.create', ['maquina_id' => $maquina->id]) }}" class="btn-primary btn-sm">Recibir en taller</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card p-5">
            <h2 class="card-t">Hoja de vida</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div><dt class="kpi-l">Propietario</dt><dd><a href="{{ route('clientes.show', $maquina->cliente) }}" class="link">{{ $maquina->cliente->nombre }}</a>
                    @php $maq = trim($maquina->marca.' '.$maquina->modelo); @endphp
                    <p><x-telefono :numero="$maquina->cliente->telefono" vacio="" :mensaje="$maquina->proximo_mantenimiento
                        ? 'Hola '.$maquina->cliente->nombre.', le saludamos de '.\App\Support\Telefono::empresa().'. Le recordamos que su '.$maq.' tiene mantenimiento programado para el '.$maquina->proximo_mantenimiento->format('d/m/Y').'. ¿Le agendamos la visita?'
                        : 'Hola '.$maquina->cliente->nombre.', le saludamos de '.\App\Support\Telefono::empresa().' sobre su '.$maq.'.'" /></p></dd></div>
                <div><dt class="kpi-l">Tipo</dt><dd>{{ $maquina->tipo_nombre }}{{ $maquina->grupos ? ' · '.$maquina->grupos.' grupos' : '' }}{{ $maquina->voltaje ? ' · '.$maquina->voltaje : '' }}</dd></div>
                <div><dt class="kpi-l">Serie</dt><dd class="font-mono">{{ $maquina->serie ?? '—' }}</dd></div>
                <div><dt class="kpi-l">Ubicación</dt><dd>{{ $maquina->ubicacion ?? '—' }}</dd></div>
                <div><dt class="kpi-l">Compra</dt><dd>{{ $maquina->fecha_compra?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt class="kpi-l">Próximo mantenimiento</dt><dd>{{ $maquina->proximo_mantenimiento?->format('d/m/Y') ?? 'Sin programar' }}</dd></div>
                @if ($maquina->notas)<div><dt class="kpi-l">Notas</dt><dd>{{ $maquina->notas }}</dd></div>@endif
            </dl>
            <div class="mt-4 grid grid-cols-2 gap-3 border-t border-crema-200 pt-4">
                <div><p class="kpi-l">Servicios</p><p class="text-xl font-semibold">{{ $resumen['ordenes'] }}</p></div>
                <div><p class="kpi-l">Invertido</p><p class="text-xl font-semibold">{{ F::pesos($resumen['invertido']) }}</p></div>
            </div>
            @if ($resumen['repuestos']->isNotEmpty())
                <p class="kpi-l mt-4">Repuestos más cambiados</p>
                <ul class="mt-1 text-sm">@foreach ($resumen['repuestos'] as $desc => $cant)<li class="flex justify-between gap-2"><span class="truncate">{{ $desc }}</span><b>{{ F::num($cant, 2) }}</b></li>@endforeach</ul>
            @endif
        </section>

        <section class="space-y-4 lg:col-span-2">
            <x-galeria :modelo="$maquina" tipo="maquina" titulo="Fotos de la máquina" />
            <h2 class="card-t pt-2">Historial de servicios</h2>
            @forelse ($maquina->ordenes as $o)
                <article class="card">
                    <div class="card-h">
                        <div class="flex items-center gap-2"><a href="{{ route('ordenes.show', $o) }}" class="link">{{ $o->numero }}</a><x-estado :estado="$o->estado" /><span class="text-xs text-espresso-600">{{ $o->tipo_nombre }}</span></div>
                        <span class="text-sm text-espresso-600">{{ $o->fecha_ingreso->format('d/m/Y') }}{{ $o->fecha_entrega ? ' → '.$o->fecha_entrega->format('d/m/Y') : '' }}</span>
                    </div>
                    <div class="space-y-2 p-5 text-sm">
                        <p><span class="kpi-l">Falla:</span> {{ $o->falla_reportada }}</p>
                        @if ($o->diagnostico)<p><span class="kpi-l">Diagnóstico:</span> {{ $o->diagnostico }}</p>@endif
                        @if ($o->trabajo_realizado)<p><span class="kpi-l">Trabajo:</span> {{ $o->trabajo_realizado }}</p>@endif
                        @if ($o->trabajos->isNotEmpty())<p><span class="kpi-l">Mano de obra:</span> {{ $o->trabajos->pluck('descripcion')->join(' · ') }}</p>@endif
                        @if ($o->repuestos->isNotEmpty())<p><span class="kpi-l">Repuestos:</span> {{ $o->repuestos->map(fn ($r) => F::num($r->cantidad, 2).' × '.$r->descripcion)->join(' · ') }}</p>@endif
                        @if ($o->fotos->isNotEmpty())
                            <div class="flex flex-wrap gap-2 pt-1">
                                @foreach ($o->fotos->take(8) as $f)
                                    <a href="{{ $f->url }}" target="_blank" class="relative block size-14 overflow-hidden rounded-lg border border-crema-200" title="{{ $f->etapa_nombre }}{{ $f->descripcion ? ' · '.$f->descripcion : '' }}">
                                        <img src="{{ $f->miniatura }}" alt="" loading="lazy" class="size-full object-cover"><span class="absolute inset-x-0 bottom-0 bg-black/55 text-center text-[9px] text-white">{{ $f->etapa_nombre }}</span></a>
                                @endforeach
                            </div>
                        @endif
                        <p class="flex flex-wrap gap-4 text-xs text-espresso-600"><span>Técnico: {{ $o->tecnico?->nombre ?? '—' }}</span><span>Total {{ F::pesos($o->total) }}</span>@if ($o->garantia_hasta)<span>Garantía hasta {{ $o->garantia_hasta->format('d/m/Y') }}</span>@endif</p>
                    </div>
                </article>
            @empty
                <p class="card p-6 text-center text-espresso-600">Esta máquina aún no tiene servicios.</p>
            @endforelse
        </section>
    </div>
</x-layouts.app>
