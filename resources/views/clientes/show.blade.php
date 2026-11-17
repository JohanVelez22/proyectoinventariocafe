@php use App\Support\Formato as F; @endphp
<x-layouts.app :titulo="$cliente->nombre">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('clientes.index') }}" class="link text-sm">← Clientes</a>
        <span class="badge bg-crema-200 text-espresso-700">{{ $cliente->tipo_nombre }}</span>
        @if ($cliente->listaPrecio->nombre !== $cliente->tipo_nombre)<span class="badge bg-sky-100 text-sky-800" title="Lista de precios del cliente">Precios: {{ $cliente->listaPrecio->nombre }}</span>@endif
        <div class="acciones-encabezado ml-auto flex flex-wrap justify-end gap-2">
            <x-historial modulo="cliente" :id="$cliente->id" />
            <a href="{{ route('clientes.edit', $cliente) }}" class="btn-light btn-sm">Editar</a>
            <a href="{{ route('maquinas.create', ['cliente_id' => $cliente->id]) }}" class="btn-light btn-sm"><x-icono n="mas" class="size-4" /> Máquina</a>
            @if (auth()->user()->tieneRol('vendedor'))<a href="{{ route('ventas.create', ['cliente_id' => $cliente->id]) }}" class="btn-primary btn-sm">Vender</a>@endif
        </div>
    </div>
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card self-start p-5 text-sm">
            <h2 class="card-t">Datos</h2>
            @if ($saldo > 0.5 || $enTaller > 0.5)
                <a href="{{ auth()->user()->tieneRol('vendedor') ? route('cartera') : '#' }}" class="mt-3 block rounded-xl border px-3 py-2 {{ $saldo > 0.5 ? 'border-red-200 bg-red-50 dark:border-red-500/30 dark:bg-red-500/10' : 'border-crema-200 bg-crema-100/60' }}">
                    @if ($saldo > 0.5)<p class="kpi-l">Saldo pendiente</p><p class="text-lg font-bold tabular-nums text-red-700">{{ F::pesos($saldo) }}</p>@endif
                    @if ($enTaller > 0.5)<p class="text-xs text-espresso-600">{{ F::pesos($enTaller) }} por cobrar al entregar en taller</p>@endif
                </a>
            @endif
            <dl class="mt-3 space-y-2">
                <div><dt class="kpi-l">Documento</dt><dd>{{ $cliente->tipo_documento }} {{ $cliente->documento ?? '—' }}</dd></div>
                <div><dt class="kpi-l">Contacto</dt><dd>{{ $cliente->contacto ?? '—' }}</dd></div>
                <div><dt class="kpi-l">Teléfono</dt><dd><x-telefono :numero="$cliente->telefono" :mensaje="'Hola '.$cliente->nombre.', le saludamos de '.\App\Support\Telefono::empresa().'.'" /></dd></div>
                <div><dt class="kpi-l">Correo</dt><dd>{{ $cliente->email ?? '—' }}</dd></div>
                <div><dt class="kpi-l">Dirección</dt><dd>{{ $cliente->direccion }} {{ $cliente->ciudad }}</dd></div>
                @if ($cliente->notas)<div><dt class="kpi-l">Notas</dt><dd>{{ $cliente->notas }}</dd></div>@endif
            </dl>
        </section>
        <div class="space-y-6 lg:col-span-2">
            <section class="card">
                <div class="card-h"><h2 class="card-t">Máquinas</h2></div>
                <table class="tabla"><tbody>
                @forelse ($cliente->maquinas as $m)
                    <tr><td><a href="{{ route('maquinas.show', $m) }}" class="link">{{ $m->marca }} {{ $m->modelo }}</a></td><td>{{ $m->tipo_nombre }}</td><td class="font-mono text-xs">{{ $m->serie }}</td>
                        <td class="num"><a href="{{ route('ordenes.create', ['maquina_id' => $m->id]) }}" class="link text-xs">Recibir en taller</a></td></tr>
                @empty
                    <tr><td class="py-4 text-center text-espresso-600">Sin máquinas registradas.</td></tr>
                @endforelse
                </tbody></table>
            </section>
            <section class="card">
                <div class="card-h"><h2 class="card-t">Órdenes de servicio</h2></div>
                <table class="tabla"><tbody>
                @forelse ($cliente->ordenes as $o)
                    <tr><td><a href="{{ route('ordenes.show', $o) }}" class="link">{{ $o->numero }}</a></td><td>{{ $o->fecha_ingreso->format('d/m/Y') }}</td><td>{{ $o->maquina->marca }} {{ $o->maquina->modelo }}</td><td><x-estado :estado="$o->estado" /></td><td class="num">{{ F::pesos($o->total) }}</td></tr>
                @empty
                    <tr><td class="py-4 text-center text-espresso-600">Sin órdenes.</td></tr>
                @endforelse
                </tbody></table>
            </section>
            <section class="card">
                <div class="card-h"><h2 class="card-t">Compras del cliente</h2></div>
                <table class="tabla"><tbody>
                @forelse ($cliente->ventas as $v)
                    <tr><td>@if (auth()->user()->tieneRol('vendedor'))<a href="{{ route('ventas.show', $v) }}" class="link">{{ $v->numero }}</a>@else{{ $v->numero }}@endif</td><td>{{ $v->fecha->format('d/m/Y') }}</td><td><x-estado :estado="$v->estado" /></td><td class="num">{{ F::pesos($v->total) }}</td></tr>
                @empty
                    <tr><td class="py-4 text-center text-espresso-600">Sin compras.</td></tr>
                @endforelse
                </tbody></table>
            </section>
        </div>
    </div>
</x-layouts.app>
