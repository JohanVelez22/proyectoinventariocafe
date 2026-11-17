@php use App\Support\Formato as F; $admin = auth()->user()->rol === 'admin'; @endphp
<x-layouts.app titulo="Caja: ingresos y egresos">
    {{-- Resumen de hoy --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div data-tono="verde" class="kpi"><p class="kpi-l">Ingresos de hoy</p><p class="kpi-v">{{ F::pesos($hoy['ingresos']) }}</p><p class="kpi-s">Ventas, abonos y otros ingresos</p></div>
        <div data-tono="rojo" class="kpi"><p class="kpi-l">Egresos de hoy</p><p class="kpi-v">{{ F::pesos($hoy['egresos']) }}</p><p class="kpi-s">Gastos y pagos a proveedores</p></div>
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Efectivo esperado en caja</p><p class="kpi-v">{{ F::pesos($hoy['efectivo_esperado']) }}</p><p class="kpi-s">Base {{ F::pesos($hoy['base_inicial']) }} + efectivo del día</p></div>
        <a href="{{ route('caja.cierre') }}" data-tono="{{ $cerradoHoy ? 'verde' : 'azul' }}" class="kpi transition hover:border-cobre-500/60">
            <p class="kpi-l">Cierre de hoy</p><p class="kpi-v">{{ $cerradoHoy ? 'Cerrada' : 'Abierta' }}</p>
            <p class="kpi-s">{{ $cerradoHoy ? 'Ver el arqueo del día' : 'Hacer el arqueo y cerrar →' }}</p>
        </a>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="min-w-0 space-y-4">
            <form class="card grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
                <input type="date" name="desde" value="{{ $desde }}" class="input mt-0" aria-label="Desde">
                <input type="date" name="hasta" value="{{ $hasta }}" class="input mt-0" aria-label="Hasta">
                <select name="tipo" class="input mt-0"><option value="">Ingresos y egresos</option><option value="ingreso" @selected(request('tipo') === 'ingreso')>Solo ingresos</option><option value="egreso" @selected(request('tipo') === 'egreso')>Solo egresos</option></select>
                <select name="concepto" class="input mt-0"><option value="">Todos los conceptos</option>@foreach ($conceptos as $c)<option value="{{ $c->id }}" @selected(request('concepto') == $c->id)>{{ $c->nombre }}</option>@endforeach</select>
                <select name="metodo" class="input mt-0"><option value="">Todos los métodos</option>@foreach (\App\Models\Pago::METODOS as $k => $v)<option value="{{ $k }}" @selected(request('metodo') === $k)>{{ $v }}</option>@endforeach</select>
                <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Filtrar</button>
            </form>

            <x-encabezado :texto="'Del '.\Illuminate\Support\Carbon::parse($desde)->format('d/m/Y').' al '.\Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y').' · Ingresos '.F::pesos($totales['ingresos']).' · Egresos '.F::pesos($totales['egresos']).' · Neto '.F::pesos($totales['ingresos'] - $totales['egresos'])">
                <x-exportar conjunto="caja" :params="['desde' => $desde, 'hasta' => $hasta]" />
                <a href="{{ route('caja.cierres') }}" class="btn-light btn-sm">Cierres</a>
            </x-encabezado>

            <div class="card overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th>Fecha</th><th>Concepto</th><th>Detalle</th><th>Método</th><th class="num">Ingreso</th><th class="num">Egreso</th>@if ($admin)<th></th>@endif</tr></thead>
                    <tbody>
                    @forelse ($movimientos as $m)
                        <tr class="{{ $m->anulado ? 'opacity-50' : '' }}" x-data="{ anular: false }">
                            <td class="whitespace-nowrap">{{ $m->fecha->format('d/m/Y') }}<p class="text-xs text-espresso-600">{{ $m->created_at->format('H:i') }}</p></td>
                            <td>{{ $m->concepto->nombre }}@if ($m->anulado)<span class="badge ml-1 bg-red-100 text-red-700">Anulado</span>@endif</td>
                            <td class="min-w-56"><p class="{{ $m->anulado ? 'line-through' : '' }}">{{ $m->descripcion }}</p><p class="text-xs text-espresso-600">{{ $m->tercero }}{{ $m->anulado ? ' · '.$m->motivo_anulacion : '' }}</p></td>
                            <td class="text-xs">{{ \App\Models\Pago::METODOS[$m->metodo] ?? $m->metodo }}</td>
                            <td class="num font-semibold text-emerald-700">{{ $m->tipo === 'ingreso' ? F::pesos($m->monto) : '' }}</td>
                            <td class="num font-semibold text-red-700">{{ $m->tipo === 'egreso' ? F::pesos($m->monto) : '' }}</td>
                            @if ($admin)
                                <td class="w-10">
                                    @if (! $m->anulado && ! $m->origen_type)
                                        <button type="button" class="btn-icon" @click="anular = !anular" title="Anular" aria-label="Anular"><x-icono n="x" class="size-4" /></button>
                                        <form x-show="anular" x-cloak method="POST" action="{{ route('caja.anular', $m) }}" class="mt-1 flex gap-1" data-titulo="¿Anular el movimiento?" data-confirmar="Deja de contar en la caja y en los reportes." data-peligro>
                                            @csrf<input name="motivo" class="input-sm w-32" placeholder="Motivo" required><button class="btn-danger btn-sm">Anular</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-10 text-center text-espresso-600">No hay movimientos en ese periodo.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $movimientos->links() }}</div>
        </div>

        {{-- Registrar ingreso o egreso manual --}}
        <div class="space-y-6">
            <form method="POST" action="{{ route('caja.store') }}" class="card space-y-3 p-5" x-data="{ tipo: 'egreso' }">
                @csrf
                <h2 class="card-t">Registrar movimiento</h2>
                <div class="grid grid-cols-2 gap-1 rounded-xl border border-crema-300 p-1">
                    <button type="button" class="btn-sm btn" :class="tipo === 'egreso' ? 'bg-red-600 text-white' : 'text-espresso-700'" @click="tipo = 'egreso'">Egreso</button>
                    <button type="button" class="btn-sm btn" :class="tipo === 'ingreso' ? 'bg-emerald-600 text-white' : 'text-espresso-700'" @click="tipo = 'ingreso'">Ingreso</button>
                </div>
                <input type="hidden" name="tipo" :value="tipo">
                <div x-show="tipo === 'egreso'"><label>Concepto</label>
                    <select :name="tipo === 'egreso' ? 'concepto_caja_id' : null" class="input">@foreach ($conceptos->where('tipo', 'egreso')->whereNull('clave') as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
                <div x-show="tipo === 'ingreso'" x-cloak><label>Concepto</label>
                    <select :name="tipo === 'ingreso' ? 'concepto_caja_id' : null" class="input">@foreach ($conceptos->where('tipo', 'ingreso')->whereNull('clave') as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label>Monto</label><input data-pesos type="text" inputmode="decimal" name="monto" class="input" required></div>
                    <div><label>Método</label><select name="metodo" class="input">@foreach (\App\Models\Pago::METODOS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                </div>
                <div><label>Descripción</label><input name="descripcion" class="input" placeholder="Pago de arriendo de noviembre" required maxlength="255"></div>
                <div><label>Tercero (opcional)</label><input name="tercero" class="input" placeholder="A quién se pagó / quién pagó" maxlength="150"></div>
                <div><label>Fecha</label><input type="date" name="fecha" value="{{ now()->toDateString() }}" class="input"></div>
                <button class="btn-primary w-full" @disabled($cerradoHoy)>Registrar</button>
                <p class="text-xs text-espresso-600">Las ventas, abonos del taller y compras entran a caja solos: aquí solo van gastos y otros movimientos.</p>
            </form>

            @if ($admin)
                <form method="POST" action="{{ route('caja.conceptos') }}" class="card space-y-3 p-5">
                    @csrf
                    <h2 class="card-t">Nuevo concepto</h2>
                    <div class="grid grid-cols-[1fr_8rem] gap-3">
                        <input name="nombre" class="input mt-0" placeholder="Ej. Publicidad" required maxlength="80">
                        <select name="tipo" class="input mt-0"><option value="egreso">Egreso</option><option value="ingreso">Ingreso</option></select>
                    </div>
                    <button class="btn-light w-full">Crear concepto</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
