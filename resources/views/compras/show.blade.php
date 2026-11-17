@php use App\Support\Formato as F; $borrador = $compra->estado === 'borrador'; @endphp
<x-layouts.app :titulo="$compra->numero.' · '.$compra->proveedor->nombre">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('compras.index') }}" class="link text-sm">← Compras</a>
        <x-estado :estado="$compra->estado === 'recibida' ? 'recibida_imp' : $compra->estado" />
        <span class="text-sm text-espresso-600">Factura {{ $compra->factura_proveedor ?: '—' }} · {{ $compra->fecha->format('d/m/Y') }} · {{ $compra->forma_pago === 'credito' ? 'Crédito' : 'Contado' }} · {{ \App\Models\Pago::METODOS[$compra->metodo] ?? $compra->metodo }}</span>
        <div class="ml-auto flex gap-2">
            <x-historial modulo="compra" :id="$compra->id" />
            @if ($borrador)
                <a href="{{ route('compras.edit', $compra) }}" class="btn-light btn-sm"><x-icono n="editar" class="size-4" /> Editar</a>
                <form method="POST" action="{{ route('compras.recibir', $compra) }}" data-titulo="¿Recibir la compra?"
                      data-confirmar="Entra el stock al inventario{{ $compra->forma_pago === 'contado' ? ' y sale '.F::pesos($compra->total).' de caja' : ' y queda como cuenta por pagar' }}. Después no se puede editar.">
                    @csrf<button class="btn-primary btn-sm">Recibir mercancía</button></form>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div data-tono="azul" class="kpi"><p class="kpi-l">Subtotal</p><p class="kpi-v">{{ F::pesos($compra->subtotal) }}</p><p class="kpi-s">{{ F::cuenta($compra->items->count(), 'producto', 'productos') }}</p></div>
        <div data-tono="violeta" class="kpi"><p class="kpi-l">IVA {{ F::num($compra->iva_pct) }} %</p><p class="kpi-v">{{ F::pesos($compra->iva) }}</p><p class="kpi-s">{{ \App\Models\Configuracion::valor('iva_como_costo') ? 'Suma al costo' : 'Descontable' }}</p></div>
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Total</p><p class="kpi-v">{{ F::pesos($compra->total) }}</p><p class="kpi-s">Pagado {{ F::pesos($compra->pagado) }}</p></div>
        <div data-tono="{{ $compra->saldo > 0 ? 'rojo' : 'verde' }}" class="kpi"><p class="kpi-l">Por pagar</p><p class="kpi-v">{{ F::pesos($compra->saldo) }}</p><p class="kpi-s">{{ $compra->estado === 'recibida' ? ($compra->saldo > 0 ? 'Cuenta por pagar al proveedor' : 'Pagada') : 'Se calcula al recibir' }}</p></div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <section class="card min-w-0">
            <div class="card-h"><h2 class="card-t">Productos</h2></div>
            <table class="tabla">
                <thead><tr><th>Código</th><th>Descripción</th><th class="num">Cant.</th><th class="num">Costo unit.</th><th class="num">Total</th>@if ($borrador)<th></th>@endif</tr></thead>
                <tbody>
                @forelse ($compra->items as $it)
                    <tr>
                        <td class="font-mono text-xs">@if ($it->producto_id)<a href="{{ route('productos.show', $it->producto_id) }}" class="link">{{ $it->codigo }}</a>@else{{ $it->codigo }} <span class="badge bg-sky-100 text-sky-800">nuevo</span>@endif</td>
                        <td>{{ $it->descripcion }}</td><td class="num">{{ F::num($it->cantidad, 2) }}</td><td class="num">{{ F::pesos($it->costo_unitario) }}</td><td class="num font-semibold">{{ F::pesos($it->total) }}</td>
                        @if ($borrador)<td class="w-10"><form method="POST" action="{{ route('compras.items.destroy', [$compra, $it]) }}">@csrf @method('DELETE')<button class="btn-icon" aria-label="Quitar"><x-icono n="x" class="size-4" /></button></form></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-espresso-600">Agregue los productos de la factura.</td></tr>
                @endforelse
                </tbody>
            </table>
            @if ($borrador)
                <form method="POST" action="{{ route('compras.items.store', $compra) }}" class="relative border-t border-crema-200 p-4"
                      x-data="{ q: '', res: [], sel: null, abierto: false, nuevo: false,
                          async buscar() { if (this.q.length < 2) { this.res = []; return; } const r = await fetch(`/buscar/productos?q=${encodeURIComponent(this.q)}`); this.res = await r.json(); this.abierto = true; } }"
                      @click.outside="abierto=false">
                    @csrf
                    <input type="hidden" name="producto_id" :value="sel?.id">
                    <div class="grid gap-2 sm:grid-cols-[1fr_6rem_9rem_auto] sm:items-end">
                        <div x-show="!nuevo"><label class="text-xs">Producto del inventario</label>
                            <input x-model="q" @input.debounce.250ms="sel=null; buscar()" class="input" placeholder="Código o descripción" autocomplete="off"></div>
                        <div x-show="nuevo" x-cloak class="grid grid-cols-[8rem_1fr] gap-2">
                            <div><label class="text-xs">Código</label><input name="codigo" class="input font-mono" :required="nuevo"></div>
                            <div><label class="text-xs">Descripción</label><input name="descripcion" class="input" :required="nuevo"></div>
                        </div>
                        <div><label class="text-xs">Cantidad</label><input name="cantidad" type="number" step="1" min="1" value="1" class="input" required></div>
                        <div><label class="text-xs">Costo unit. (sin IVA)</label><input data-pesos type="text" inputmode="decimal" name="costo_unitario" class="input" required></div>
                        <button class="btn-dark" :disabled="!nuevo && !sel">Agregar</button>
                    </div>
                    <ul x-show="abierto && res.length && !nuevo" x-cloak class="menu-flotante inset-x-4 mt-1 max-h-72 overflow-auto">
                        <template x-for="p in res" :key="p.id">
                            <li><button type="button" @click="sel=p; q=p.codigo+' · '+p.descripcion; abierto=false" class="menu-item justify-between">
                                <span class="min-w-0 truncate"><span class="font-mono text-xs" x-text="p.codigo"></span> <span x-text="p.descripcion"></span></span>
                                <span class="text-xs whitespace-nowrap text-espresso-600" x-text="'Costo ' + pesos(p.costo) + ' · ' + p.stock + ' u'"></span>
                            </button></li>
                        </template>
                    </ul>
                    <button type="button" class="link mt-2 text-xs" @click="nuevo = !nuevo; sel = null" x-text="nuevo ? '← Buscar en el inventario' : '+ Producto que no está en el inventario'"></button>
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
