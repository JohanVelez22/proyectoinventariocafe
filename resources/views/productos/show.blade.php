@php use App\Support\Formato as F; $admin = auth()->user()->rol === 'admin'; @endphp
<x-layouts.app :titulo="$producto->codigo.' · '.$producto->descripcion">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('productos.index') }}" class="link text-sm">← Inventario</a>
        @if (! $producto->activo)<span class="badge bg-red-100 text-red-700">Inactivo</span>@endif
        @if ($admin)<div class="acciones-encabezado ml-auto flex flex-wrap justify-end gap-2"><x-historial modulo="producto" :id="$producto->id" /><a href="{{ route('productos.edit', $producto) }}" class="btn-light btn-sm">Editar</a></div>@endif
    </div>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div data-tono="azul" class="kpi"><p class="kpi-l">Stock</p><p class="kpi-v {{ $producto->stock_bajo ? 'text-red-700' : '' }}">{{ F::num($producto->stock, 2) }} <span class="text-sm font-normal text-espresso-600">{{ $producto->unidad }}</span></p><p class="text-xs text-espresso-600">Mínimo {{ F::num($producto->stock_minimo, 2) }} · {{ $producto->ubicacion ? 'Ubicación '.$producto->ubicacion : 'Sin ubicación' }}</p></div>
        @if ($admin)
            <div data-tono="violeta" class="kpi"><p class="kpi-l">Costo promedio</p><p class="kpi-v">{{ F::pesos($producto->costo_promedio) }}</p><p class="text-xs text-espresso-600">Último costo puesto {{ F::pesos($producto->ultimo_costo) }}</p></div>
        @endif
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Precio público</p><p class="kpi-v">{{ F::pesos($producto->precio_publico) }}</p><p class="text-xs text-espresso-600">Posible venta {{ $producto->precio_sugerido ? F::pesos($producto->precio_sugerido) : '—' }} · Máx. {{ $producto->precio_maximo ? F::pesos($producto->precio_maximo) : '—' }}</p></div>
        <div data-tono="verde" class="kpi"><p class="kpi-l">Datos</p><p class="mt-1 text-sm">{{ $producto->categoria?->nombre }}</p><p class="text-xs text-espresso-600">{{ $producto->proveedor?->nombre }} · {{ $producto->origen }} · HS {{ $producto->hs_code ?? '—' }}{{ $producto->peso_g ? ' · '.$producto->peso_g.' g' : '' }}</p></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card">
            <div class="card-h"><h2 class="card-t">Precio por tipo de cliente</h2></div>
            <table class="tabla">
                <tbody>
                @foreach ($listas as $l)
                    @php $precio = $producto->precioPara($l); $manual = $producto->precios->firstWhere('lista_precio_id', $l->id); @endphp
                    <tr>
                        <td>{{ $l->nombre }}@if ($manual)<span class="badge ml-1 bg-sky-100 text-sky-800">manual</span>@endif</td>
                        <td class="num font-semibold">{{ F::pesos($precio) }}</td>
                        @if ($admin)<td class="num text-xs text-espresso-600">{{ $producto->costo_promedio > 0 ? F::num(($precio / $producto->costo_promedio - 1) * 100, 0).' %' : '' }}</td>@endif
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if ($admin)<p class="px-5 py-3 text-xs text-espresso-600">El % es el margen sobre el costo promedio.</p>@endif
        </section>

        @if ($admin)
            <section class="card lg:col-span-2" x-data="{ tipo: 'ajuste_entrada' }">
                <div class="card-h"><h2 class="card-t">Ajuste de inventario</h2></div>
                <form method="POST" action="{{ route('productos.ajuste', $producto) }}" class="grid gap-3 p-5 sm:grid-cols-2 sm:items-end xl:grid-cols-[11rem_8rem_minmax(0,1fr)_auto]">
                    @csrf
                    <div><label>Tipo</label><select name="tipo" x-model="tipo" class="input"><option value="ajuste_entrada">Entrada (+)</option><option value="ajuste_salida">Salida (−)</option></select></div>
                    <div><label>Cantidad</label><input name="cantidad" type="number" step="0.01" min="0.01" class="input" required></div>
                    <div><label>Motivo</label><input name="motivo" class="input" placeholder="Conteo físico, pieza dañada, muestra…" required></div>
                    <button class="btn-dark">Registrar</button>
                </form>
                @if ($compras->isNotEmpty())
                    <div class="border-t border-crema-200 px-5 pt-3 text-xs font-semibold uppercase text-espresso-600">Últimas importaciones</div>
                    <table class="tabla">
                        <tbody>
                        @foreach ($compras as $c)
                            <tr><td><a href="{{ route('importaciones.show', $c->importacion) }}" class="link">{{ $c->importacion->numero }}</a> · {{ $c->importacion->fecha->format('d/m/Y') }}</td>
                                <td class="num">{{ F::num($c->cantidad, 2) }} u</td><td class="num">{{ F::moneda($c->precio_moneda, $c->importacion->moneda) }}</td>
                                <td class="num">{{ $c->costo_unitario ? F::pesos($c->costo_unitario) : '—' }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        @endif
    </div>

    <x-galeria :modelo="$producto" tipo="producto" :puede-editar="$admin" titulo="Fotos del repuesto" class="mt-6" />

    <section class="card mt-6">
        <div class="card-h"><h2 class="card-t">Kardex (movimientos)</h2><x-exportar conjunto="kardex" :params="['producto' => $producto->id]" /></div>
        <div class="overflow-x-auto">
            <table class="tabla">
                <thead><tr><th>Fecha</th><th>Movimiento</th><th>Referencia</th><th class="num">Cantidad</th><th class="num">Saldo</th>@if ($admin)<th class="num">Costo unit.</th><th class="num">Costo prom.</th>@endif<th>Usuario</th></tr></thead>
                <tbody>
                @forelse ($movimientos as $m)
                    @php
                        $ref = $m->referencia;
                        $url = match (true) {
                            $ref instanceof \App\Models\Venta => route('ventas.show', $ref),
                            $ref instanceof \App\Models\OrdenServicio => route('ordenes.show', $ref),
                            $ref instanceof \App\Models\Importacion && $admin => route('importaciones.show', $ref),
                            default => null,
                        };
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        <td>{{ $m->tipo_nombre }}<p class="text-xs text-espresso-600">{{ $m->detalle }}</p></td>
                        <td>@if ($url)<a href="{{ $url }}" class="link">{{ $ref->numero }}</a>@else — @endif</td>
                        <td class="num font-semibold {{ $m->cantidad < 0 ? 'text-red-700' : 'text-emerald-700' }}">{{ $m->cantidad > 0 ? '+' : '' }}{{ F::num($m->cantidad, 2) }}</td>
                        <td class="num">{{ F::num($m->saldo, 2) }}</td>
                        @if ($admin)<td class="num">{{ F::pesos($m->costo_unitario) }}</td><td class="num">{{ F::pesos($m->costo_promedio) }}</td>@endif
                        <td class="text-xs">{{ $m->user?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-6 text-center text-espresso-600">Sin movimientos.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $movimientos->links() }}</div>
    </section>
</x-layouts.app>
