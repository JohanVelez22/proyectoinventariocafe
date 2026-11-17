@php use App\Support\Formato as F; $t = $calc['totales']; $edit = $imp->editable; @endphp
<x-layouts.app :titulo="$imp->numero.' · '.$imp->proveedor->nombre">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('importaciones.index') }}" class="link text-sm">← Importaciones</a>
        <x-estado :estado="$imp->estado === 'recibida' ? 'recibida_imp' : $imp->estado" />
        <span class="text-sm text-espresso-600">Factura {{ $imp->factura_proveedor ?: '—' }} · {{ $imp->fecha->format('d/m/Y') }}{{ $imp->recibida_en ? ' · recibida '.$imp->recibida_en->format('d/m/Y H:i') : '' }}</span>
        <div class="acciones-encabezado ml-auto flex flex-wrap justify-end gap-2">
            <x-historial modulo="importacion" :id="$imp->id" />
            <x-exportar conjunto="importacion" :params="['id' => $imp->id]" />
            @if ($edit)
                <a href="{{ route('importaciones.edit', $imp) }}" class="btn-light btn-sm">Parámetros</a>
                <form method="POST" action="{{ route('importaciones.recibir', $imp) }}" data-titulo="¿Recibir la mercancía?" data-confirmar="Entra el stock al inventario y se actualizan costos y precios. Después no se puede editar.">@csrf<button class="btn-primary btn-sm" @disabled($imp->items->isEmpty()) title="{{ $imp->items->isEmpty() ? 'Agregue al menos una línea para recibir la importación' : 'Entra el stock al inventario' }}">Recibir mercancía</button></form>
            @elseif ($imp->estado === 'recibida')
                <form method="POST" action="{{ route('importaciones.anular', $imp) }}" data-titulo="¿Anular la importación?" data-confirmar="Se saca del inventario el stock que entró con ella." data-peligro>@csrf<button class="btn-danger btn-sm">Anular</button></form>
            @endif
        </div>
    </div>

    {{-- Resumen de la cadena de costo --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 2xl:grid-cols-6">
        <div data-tono="azul" class="kpi"><p class="kpi-l">Mercancía</p><p class="kpi-v text-xl">{{ F::moneda($t['valor_moneda'], $imp->moneda) }}</p><p class="text-xs text-espresso-600">× TRM {{ F::num($imp->trm, 2) }} = {{ F::pesos($t['valor_cop']) }}</p></div>
        <div data-tono="violeta" class="kpi"><p class="kpi-l">Arancel {{ F::num($imp->arancel_pct, 2) }} %</p><p class="kpi-v text-xl">{{ F::pesos($t['arancel']) }}</p><p class="text-xs text-espresso-600">sobre la mercancía en pesos</p></div>
        <div data-tono="violeta" class="kpi"><p class="kpi-l">IVA {{ F::num($imp->iva_pct, 2) }} %</p><p class="kpi-v text-xl">{{ F::pesos($t['iva']) }}</p><p class="text-xs text-espresso-600">{{ $imp->iva_como_costo ? 'sumado al costo' : 'descontable (no suma)' }}</p></div>
        <div data-tono="azul" class="kpi"><p class="kpi-l">Envío + otros</p><p class="kpi-v text-xl">{{ F::pesos($t['flete'] + $t['otros']) }}</p>
            <p class="text-xs text-espresso-600">@if ($t['tarifa_gramo_efectiva']) = {{ F::num($t['tarifa_gramo_efectiva'], 1) }} COP/g @elseif ($imp->peso_neto_kg && $t['flete_factura_cop']) ≈ {{ F::num($t['flete_factura_cop'] / ($imp->peso_neto_kg * 1000), 1) }} COP/g (por peso neto) @endif</p></div>
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Costo puesto</p><p class="kpi-v text-xl">{{ F::pesos($t['costo']) }}</p><p class="text-xs text-espresso-600">{{ F::num($t['unidades'], 2) }} unidades</p></div>
        <div data-tono="verde" class="kpi"><p class="kpi-l">Venta proyectada</p><p class="kpi-v text-xl">{{ F::pesos($t['venta']) }}</p><p class="text-xs text-emerald-700">+{{ F::pesos($t['utilidad']) }} ({{ $t['costo'] > 0 ? F::num($t['utilidad'] / $t['costo'] * 100, 1) : 0 }} %)</p></div>
    </div>
    @php
        $bajoCosto = $imp->items->filter(fn ($it) => ($it->precio_sugerido && $it->precio_sugerido < $calc['lineas'][$it->id]['costo_unitario'])
            || ($it->precio_maximo && $it->precio_maximo < $calc['lineas'][$it->id]['costo_unitario']));
    @endphp
    @if ($bajoCosto->isNotEmpty())
        <div class="mt-4 flex gap-3 rounded-xl border border-red-200 bg-red-50/90 px-4 py-3 text-sm text-red-800">
            <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
            <p><b>{{ \App\Support\Formato::cuenta($bajoCosto->count(), 'referencia tiene', 'referencias tienen') }} "posible venta" o "máximo" por debajo del costo puesto</b> (vender a ese precio da pérdida):
                {{ $bajoCosto->pluck('codigo')->join(', ') }}. Están resaltadas en rojo en la hoja. El sistema nunca vende por debajo del costo + margen mínimo de cada lista.</p>
        </div>
    @endif
    @foreach ($t['avisos'] as $a)<p class="mt-3 rounded-lg bg-amber-50 px-4 py-2 text-sm text-amber-800">{{ $a }}</p>@endforeach

    @if ($edit)
        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section class="card">
                <div class="card-h"><h2 class="card-t">Agregar línea</h2></div>
                <form method="POST" action="{{ route('importaciones.items.store', $imp) }}" class="grid grid-cols-2 gap-3 p-5 sm:grid-cols-6 sm:items-end">
                    @csrf
                    <div class="sm:col-span-2"><label>Código *</label><input name="codigo" class="input font-mono" required list="codigos"></div>
                    <div class="col-span-2 sm:col-span-4"><label>Descripción (si es nuevo)</label><input name="descripcion" class="input"></div>
                    <div><label>Cant. *</label><input name="cantidad" type="number" step="0.01" min="0.01" class="input" required></div>
                    <div><label>Precio {{ $imp->moneda }} *</label><input name="precio_moneda" type="number" step="0.0001" min="0" class="input" required></div>
                    <div><label>Peso g</label><input name="peso_g" type="number" min="0" class="input"></div>
                    <div class="sm:col-span-3"><button class="btn-dark w-full">Agregar</button></div>
                </form>
            </section>
            <section class="card">
                <div class="card-h"><h2 class="card-t">Pegar desde Excel o la factura</h2></div>
                <form method="POST" action="{{ route('importaciones.pegar', $imp) }}" class="p-5">
                    @csrf
                    <textarea name="texto" rows="4" class="input font-mono text-xs" placeholder="código [TAB] descripción [TAB] cantidad [TAB] precio [TAB] peso_g&#10;300015	BOBINA ELECTROVALVULA ODE V220	3	8,685	200"></textarea>
                    <button class="btn-dark mt-3">Pegar líneas</button>
                </form>
            </section>
        </div>
    @endif

    {{-- Hoja de costeo: mismas columnas del Excel --}}
    <form method="POST" action="{{ route('importaciones.items.update', $imp) }}" class="card mt-6">
        @csrf @method('PUT')
        <div class="card-h">
            <h2 class="card-t">Hoja de costeo ({{ $imp->items->count() }} líneas)</h2>
            <p class="hidden text-xs text-espresso-600 md:block">Factores vacíos = regla por defecto (costo ≤ umbral: ×{{ \App\Models\Configuracion::valor('factor_ganancia') }} × {{ \App\Models\Configuracion::valor('factor_gastos') }}; mayor: ×{{ \App\Models\Configuracion::valor('factor_ganancia_alto') }} × {{ \App\Models\Configuracion::valor('factor_gastos_alto') }})</p>
            @if ($edit)<button class="btn-primary btn-sm">Guardar cambios y recalcular</button>@endif
        </div>
        <div class="max-h-[70vh] overflow-auto">
            <table class="tabla text-xs">
                <thead class="sticky top-0 z-10"><tr>
                    <th class="num">Cant.</th><th>Código</th><th>Descripción</th><th class="num">{{ $imp->moneda }}</th><th class="num">Conversión</th>
                    <th class="num">+Arancel</th><th class="num">+IVA</th><th class="num">Peso g</th><th class="num">Envío u.</th>
                    <th class="num bg-crema-200!">Costo (subtotal)</th><th class="num">F. gan.</th><th class="num">F. gastos</th>
                    <th class="num bg-crema-200!">Precio calc.</th><th class="num">Posible venta</th><th class="num">Máximo</th><th class="num">Total unid.</th>@if ($edit)<th></th>@endif
                </tr></thead>
                <tbody>
                @foreach ($imp->items as $it)
                    @php $c = $calc['lineas'][$it->id]; $n = "items[{$it->id}]"; @endphp
                    <tr>
                        <td class="num">@if ($edit)<input name="{{ $n }}[cantidad]" value="{{ $it->cantidad + 0 }}" class="input-sm w-16 text-right">@else{{ F::num($it->cantidad, 2) }}@endif</td>
                        <td class="font-mono whitespace-nowrap">@if ($it->producto_id)<a href="{{ route('productos.show', $it->producto_id) }}" class="link">{{ $it->codigo }}</a>@else{{ $it->codigo }} <span class="badge bg-sky-100 text-sky-800">nuevo</span>@endif</td>
                        <td class="min-w-56">{{ $it->descripcion }}</td>
                        <td class="num">@if ($edit)<input name="{{ $n }}[precio_moneda]" value="{{ $it->precio_moneda + 0 }}" class="input-sm w-20 text-right">@else{{ F::num($it->precio_moneda, 4) }}@endif</td>
                        <td class="num">{{ F::num($c['valor_cop']) }}</td>
                        <td class="num">{{ F::num($c['con_arancel']) }}</td>
                        <td class="num">{{ F::num($c['con_iva']) }}</td>
                        <td class="num">@if ($edit)<input name="{{ $n }}[peso_g]" value="{{ $it->peso_g }}" class="input-sm w-16 text-right">@else{{ $it->peso_g ?? '—' }}@endif</td>
                        <td class="num">{{ F::num($c['flete_unitario'] + $c['otros_unitario']) }}</td>
                        <td class="num bg-crema-100 font-semibold">{{ F::num($c['costo_unitario']) }}</td>
                        <td class="num">@if ($edit)<input name="{{ $n }}[factor_ganancia]" value="{{ $it->factor_ganancia ? $it->factor_ganancia + 0 : '' }}" placeholder="{{ $c['factor_ganancia'] }}" class="input-sm w-14 text-right">@else{{ $c['factor_ganancia'] }}@endif</td>
                        <td class="num">@if ($edit)<input name="{{ $n }}[factor_gastos]" value="{{ $it->factor_gastos ? $it->factor_gastos + 0 : '' }}" placeholder="{{ $c['factor_gastos'] }}" class="input-sm w-14 text-right">@else{{ $c['factor_gastos'] }}@endif</td>
                        <td class="num bg-crema-100 font-semibold">{{ F::num($c['precio_calculado']) }}</td>
                        <td class="num {{ $it->precio_sugerido && $it->precio_sugerido < $c['costo_unitario'] ? 'bg-red-500/10 text-red-700 font-semibold' : '' }}" title="{{ $it->precio_sugerido && $it->precio_sugerido < $c['costo_unitario'] ? 'Por debajo del costo: venta a pérdida' : '' }}">@if ($edit)<input data-pesos type="text" inputmode="decimal" name="{{ $n }}[precio_sugerido]" value="{{ $it->precio_sugerido ? $it->precio_sugerido + 0 : '' }}" class="input-sm w-24 text-right">@else{{ $it->precio_sugerido ? F::num($it->precio_sugerido) : '—' }}@endif</td>
                        <td class="num {{ $it->precio_maximo && $it->precio_maximo < $c['costo_unitario'] ? 'bg-red-500/10 text-red-700 font-semibold' : '' }}">@if ($edit)<input data-pesos type="text" inputmode="decimal" name="{{ $n }}[precio_maximo]" value="{{ $it->precio_maximo ? $it->precio_maximo + 0 : '' }}" class="input-sm w-24 text-right">@else{{ $it->precio_maximo ? F::num($it->precio_maximo) : '—' }}@endif</td>
                        <td class="num">{{ F::num($c['total_venta']) }}</td>
                        @if ($edit)<td><button form="del-{{ $it->id }}" class="btn-icon" title="Quitar línea" aria-label="Quitar línea"><x-icono n="x" class="size-4" /></button></td>@endif
                    </tr>
                @endforeach
                </tbody>
                <tfoot class="sticky bottom-0 bg-crema-100 font-semibold">
                    <tr><td class="num px-3 py-2">{{ F::num($t['unidades'], 2) }}</td><td colspan="2" class="px-3">Totales</td>
                        <td class="num px-3">{{ F::num($t['valor_moneda'], 2) }}</td><td class="num px-3">{{ F::num($t['valor_cop']) }}</td>
                        <td colspan="4"></td><td class="num px-3">{{ F::num($t['costo']) }}</td><td colspan="2"></td><td colspan="3"></td>
                        <td class="num px-3">{{ F::num($t['venta']) }}</td>@if ($edit)<td></td>@endif</tr>
                </tfoot>
            </table>
        </div>
    </form>
    @if ($edit)
        @foreach ($imp->items as $it)
            <form id="del-{{ $it->id }}" method="POST" action="{{ route('importaciones.items.destroy', [$imp, $it]) }}" class="hidden">@csrf @method('DELETE')</form>
        @endforeach
    @endif
    @if ($imp->notas)<p class="mt-4 text-sm text-espresso-600">{{ $imp->notas }}</p>@endif
</x-layouts.app>
