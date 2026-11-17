@php use App\Support\Formato as F; $borrador = $compra->estado === 'borrador'; @endphp
<x-layouts.app :titulo="$compra->numero.' · '.$compra->proveedor->nombre">
    @if ($borrador)<x-pasos :pasos="[['Datos de la factura', 'Proveedor, fecha, forma de pago e IVA'], ['Artículos', 'Código o artículo nuevo, cantidad y costo o valor'], ['Recibir mercancía', 'Entra al inventario y a caja o cuentas por pagar']]" :actual="$compra->items->isEmpty() ? 2 : 3" />@endif
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('compras.index') }}" class="link text-sm">← Compras</a>
        <x-estado :estado="$compra->estado === 'recibida' ? 'recibida_imp' : $compra->estado" />
        <x-telefono :numero="$compra->proveedor->telefono" vacio="" class="text-sm" :mensaje="'Hola, le escribimos de '.\App\Support\Telefono::empresa().' sobre la compra '.($compra->factura_proveedor ? 'factura '.$compra->factura_proveedor : $compra->numero).'.'" />
        <span class="text-sm text-espresso-600">Factura {{ $compra->factura_proveedor ?: '—' }} · {{ $compra->fecha->format('d/m/Y') }} · {{ $compra->forma_pago === 'credito' ? 'Crédito' : 'Contado' }} · {{ \App\Models\Pago::METODOS[$compra->metodo] ?? $compra->metodo }}</span>
        <div class="acciones-encabezado ml-auto flex flex-wrap justify-end gap-2">
            <x-historial modulo="compra" :id="$compra->id" />
            @if ($borrador)
                <a href="{{ route('compras.edit', $compra) }}" class="btn-light btn-sm"><x-icono n="editar" class="size-4" /> Editar</a>
                <form method="POST" action="{{ route('compras.recibir', $compra) }}" data-titulo="¿Recibir la compra?"
                      data-confirmar="Entra el stock al inventario{{ $compra->forma_pago === 'contado' ? ' y sale '.F::pesos($compra->total).' de caja' : ' y queda como cuenta por pagar' }}. Después no se puede editar.">
                    @csrf<button class="btn-primary btn-sm" @disabled($compra->items->isEmpty()) title="{{ $compra->items->isEmpty() ? 'Agregue al menos un artículo para recibir la compra' : 'Entra el stock al inventario' }}">Recibir mercancía</button></form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        <div data-tono="azul" class="kpi"><p class="kpi-l">Subtotal</p><p class="kpi-v">{{ F::pesos($compra->subtotal) }}</p><p class="kpi-s">{{ F::cuenta($compra->items->count(), 'producto', 'productos') }}</p></div>
        <div data-tono="violeta" class="kpi"><p class="kpi-l">IVA {{ F::num($compra->iva_pct) }} %</p><p class="kpi-v">{{ F::pesos($compra->iva) }}</p><p class="kpi-s">{{ \App\Models\Configuracion::valor('iva_como_costo') ? 'Suma al costo' : 'Descontable' }}</p></div>
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Total</p><p class="kpi-v">{{ F::pesos($compra->total) }}</p><p class="kpi-s">Pagado {{ F::pesos($compra->pagado) }}</p></div>
        <div data-tono="{{ $compra->saldo > 0 ? 'rojo' : 'verde' }}" class="kpi"><p class="kpi-l">Por pagar</p><p class="kpi-v">{{ F::pesos($compra->saldo) }}</p><p class="kpi-s">{{ $compra->estado === 'recibida' ? ($compra->saldo > 0 ? 'Cuenta por pagar al proveedor' : 'Pagada') : 'Se calcula al recibir' }}</p></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <section class="card min-w-0 self-start">
            <div class="card-h"><h2 class="card-t">Productos</h2></div>
            <div class="overflow-x-auto">
            <table class="tabla">
                <thead><tr><th>Código</th><th>Artículo</th><th class="num">Cant.</th><th class="num">Costo unit.</th><th class="num">Valor</th><th class="num">Precio de venta</th>@if ($borrador)<th></th>@endif</tr></thead>
                <tbody>
                @forelse ($compra->items as $it)
                    <tr>
                        <td class="font-mono text-xs whitespace-nowrap">@if ($it->producto_id)<a href="{{ route('productos.show', $it->producto_id) }}" class="link">{{ $it->codigo }}</a>@else{{ $it->codigo }} <span class="badge bg-sky-100 text-sky-800">nuevo</span>@endif</td>
                        <td class="min-w-48">{{ $it->descripcion }}@if (! $it->producto_id)<p class="text-xs text-espresso-600">{{ $it->categoria?->nombre ?? 'Otros' }}</p>@endif</td>
                        <td class="num">{{ F::num($it->cantidad, 2) }}</td><td class="num">{{ F::pesos($it->costo_unitario) }}</td><td class="num font-semibold">{{ F::pesos($it->total) }}</td>
                        <td class="num whitespace-nowrap">
                            @if ($it->precio_venta > 0){{ F::pesos($it->precio_venta) }}<p class="text-xs text-espresso-600">fijado en la compra</p>
                            @elseif ($it->producto && $it->producto->precio_publico > 0 && ! $compra->actualizar_precios){{ F::pesos($it->producto->precio_publico) }}<p class="text-xs text-espresso-600">se mantiene</p>
                            @else<span class="text-espresso-600">Automático</span><p class="text-xs text-espresso-600">regla del Excel</p>@endif
                        </td>
                        @if ($borrador)<td class="w-10"><form method="POST" action="{{ route('compras.items.destroy', [$compra, $it]) }}">@csrf @method('DELETE')<button class="btn-icon" aria-label="Quitar"><x-icono n="x" class="size-4" /></button></form></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-espresso-600">Todavía no hay artículos: agréguelos con el formulario de abajo (del inventario o nuevos), con la cantidad y el costo unitario o el valor total de la línea.</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
            @if ($borrador)
                <form method="POST" action="{{ route('compras.items.store', $compra) }}" class="relative space-y-3 border-t border-crema-200 p-4"
                      x-data="articuloCompra(@js($regla), {{ (float) $compra->iva_pct }})" @click.outside="abierto=false">
                    @csrf
                    <input type="hidden" name="producto_id" :value="sel?.id">
                    <input type="hidden" name="valor_total" :value="modo === 'total' ? numero(total) : ''">
                    <input type="hidden" name="costo_unitario" :value="modo === 'unitario' ? numero(unitario) : ''">

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold text-espresso-900">Agregar artículo</p>
                        <div class="flex rounded-lg border border-crema-300 p-0.5 text-xs font-semibold" role="group" aria-label="Tipo de artículo">
                            <button type="button" class="rounded-md px-2.5 py-1" :class="!nuevo ? 'bg-cobre-600 text-white' : 'text-espresso-700'" @click="nuevo=false">Del inventario</button>
                            <button type="button" class="rounded-md px-2.5 py-1" :class="nuevo ? 'bg-cobre-600 text-white' : 'text-espresso-700'" @click="nuevo=true; sel=null; q=''">Artículo nuevo</button>
                        </div>
                    </div>

                    <div x-show="!nuevo" class="relative">
                        <label class="text-xs">Artículo del inventario *</label>
                        <input x-model="q" @input.debounce.250ms="sel=null; buscar()" class="input" placeholder="Código o descripción" autocomplete="off">
                        <ul x-show="abierto && res.length" x-cloak class="lista-busqueda inset-x-0">
                            <template x-for="p in res" :key="p.id">
                                <li><button type="button" @click="elegir(p)">
                                    <span class="min-w-0"><span class="codigo" x-text="p.codigo"></span><span class="descripcion" x-text="p.descripcion"></span></span>
                                    <span class="valores"><span class="block text-xs" x-text="'Último costo ' + pesos(p.ultimo_costo)"></span><span class="text-xs text-espresso-600" x-text="'Stock ' + p.stock + ' · venta ' + pesos(p.precio_publico)"></span></span>
                                </button></li>
                            </template>
                        </ul>
                        <p x-show="sel" x-cloak class="mt-1 text-xs text-espresso-600">Stock actual <b x-text="sel?.stock"></b> · precio de venta actual <b x-text="pesos(sel?.precio_publico)"></b></p>
                    </div>
                    <div x-show="nuevo" x-cloak class="grid gap-2 sm:grid-cols-[9rem_1fr_12rem]">
                        <div><label class="text-xs">Código *</label><input name="codigo" class="input font-mono" :required="nuevo" :disabled="!nuevo" maxlength="40"></div>
                        <div><label class="text-xs">Descripción *</label><input name="descripcion" class="input" :required="nuevo" :disabled="!nuevo" maxlength="255"></div>
                        <div><label class="text-xs">Categoría</label>
                            <select name="categoria_id" class="input" :disabled="!nuevo"><option value="">Otros</option>@foreach ($categorias as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
                    </div>

                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div><label class="text-xs">Cantidad *</label><input name="cantidad" type="number" step="1" min="1" x-model.number="cantidad" class="input" required></div>
                        <div><label class="text-xs">Costo unitario (sin IVA)</label>
                            <input type="text" inputmode="decimal" class="input" :value="unitario ? miles(unitario) : ''" @input="unitario = leer($event.target.value); modo = 'unitario'" placeholder="0"></div>
                        <div><label class="text-xs">Valor total de la línea</label>
                            <input type="text" inputmode="decimal" class="input" :value="total ? miles(total) : ''" @input="total = leer($event.target.value); modo = 'total'" placeholder="0"></div>
                        <div><label class="text-xs">Precio de venta</label>
                            <input data-pesos type="text" inputmode="decimal" name="precio_venta" class="input" :placeholder="sugerido ? 'Auto ' + miles(sugerido) : 'Automático'"></div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-cobre-500/5 px-3 py-2 text-xs text-espresso-700" x-show="unitario > 0" x-cloak>
                        <span>Con IVA: <b x-text="pesos(total * (1 + iva / 100))"></b></span>
                        <span>Costo al inventario: <b x-text="pesos(costoInventario) + ' c/u'"></b></span>
                        <span>Precio sugerido: <b x-text="pesos(sugerido)"></b></span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs text-espresso-600">Escriba el costo unitario <b>o</b> el valor total de la línea, como venga en la factura: el otro se calcula solo. El precio de venta es opcional.</p>
                        <button class="btn-dark shrink-0" :disabled="(!nuevo && !sel) || !(unitario > 0)">Agregar</button>
                    </div>
                </form>
            @endif
        </section>

        <div class="space-y-6">
            <section class="card">
                <div class="card-h"><h2 class="card-t">Pagos al proveedor</h2></div>
                <ul class="divide-y divide-crema-200/60 text-sm">
                    @forelse ($compra->pagos as $p)
                        <li class="flex justify-between px-5 py-2 {{ $p->anulado ? 'line-through opacity-50' : '' }}"><span>{{ $p->fecha->format('d/m/Y') }} · {{ \App\Models\Pago::METODOS[$p->metodo] ?? $p->metodo }}</span><b class="tabular-nums">{{ F::pesos($p->monto) }}</b></li>
                    @empty
                        <li class="px-5 py-3 text-espresso-600">{{ $compra->forma_pago === 'contado' ? 'Se paga de caja al recibir.' : 'Sin pagos.' }}</li>
                    @endforelse
                </ul>
                @if ($compra->saldo > 0)
                    <form method="POST" action="{{ route('compras.pagar', $compra) }}" class="grid grid-cols-2 gap-2 border-t border-crema-200 p-4">
                        @csrf
                        <input data-pesos type="text" inputmode="decimal" name="monto" value="{{ $compra->saldo }}" class="input mt-0" required>
                        <select name="metodo" class="input mt-0">@foreach (\App\Models\Pago::METODOS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                        <button class="btn-dark col-span-2">Registrar pago</button>
                    </form>
                @endif
            </section>
            @if ($compra->estado !== 'anulada')
                <form method="POST" action="{{ route('compras.anular', $compra) }}" class="card space-y-2 p-5" data-titulo="¿Anular la compra?"
                      data-confirmar="{{ $compra->estado === 'recibida' ? 'Sale del inventario lo que entró y se anulan sus pagos de caja.' : 'La compra queda anulada.' }}" data-peligro>
                    @csrf
                    <label>Anular compra</label>
                    <input name="motivo" class="input" placeholder="Motivo" required>
                    <button class="btn-danger w-full">Anular</button>
                </form>
            @else
                <p class="card p-5 text-sm text-red-700">Anulada: {{ $compra->motivo_anulacion }}</p>
            @endif
        </div>
    </div>
</x-layouts.app>
