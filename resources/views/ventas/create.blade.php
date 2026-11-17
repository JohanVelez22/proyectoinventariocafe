<x-layouts.app titulo="Nueva venta">
    <form method="POST" action="{{ route('ventas.store') }}"
          x-data="venta({ clienteId: '{{ old('cliente_id', $clienteId) }}', listaId: '{{ old('lista_precio_id', $clientes->firstWhere('id', $clienteId)?->lista_precio_id ?? $listas->first()->id) }}', clientes: @js($clientes) })"
          @keydown.enter="$event.target.tagName === 'INPUT' && $event.preventDefault()" class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        @csrf
        <div class="space-y-4">
            <section class="card grid gap-4 p-5 sm:grid-cols-[1fr_16rem]">
                <div>
                    <label>Cliente</label>
                    <select name="cliente_id" x-model="clienteId" class="input" required>
                        <option value="">Seleccione…</option>
                        @foreach ($clientes as $c)<option value="{{ $c->id }}">{{ $c->nombre }}{{ $c->documento ? ' · '.$c->documento : '' }}</option>@endforeach
                    </select>
                    <a href="{{ route('clientes.create', ['volver' => route('ventas.create', [], false)]) }}" class="link mt-1 inline-block text-xs">+ Crear cliente nuevo</a>
                </div>
                <div>
                    <label>Lista de precio</label>
                    <select name="lista_precio_id" x-ref="lista" x-model="listaId" @change="repreciar()" class="input">
                        @foreach ($listas as $l)<option value="{{ $l->id }}">{{ $l->nombre }}</option>@endforeach
                    </select>
                    <p class="mt-1 text-xs text-espresso-600">Se toma del tipo de cliente; puede cambiarla.</p>
                </div>
            </section>

            <section class="card">
                <div class="relative p-5" @click.outside="abierto=false">
                    <label>Agregar producto</label>
                    <input x-ref="buscar" x-model="q" @input.debounce.250ms="buscar()" @keydown.enter.prevent="resultados[0] && agregar(resultados[0])"
                           class="input" placeholder="Código o descripción (Enter agrega el primero)" autocomplete="off">
                    <ul x-show="abierto" x-cloak class="absolute inset-x-5 z-20 mt-1 max-h-80 overflow-auto rounded-lg border border-crema-300 bg-white shadow-lg">
                        <template x-for="p in resultados" :key="p.id">
                            <li><button type="button" @click="agregar(p)" class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-crema-100">
                                <span class="min-w-0"><span class="font-mono text-xs text-espresso-600" x-text="p.codigo"></span> <span class="block truncate" x-text="p.descripcion"></span></span>
                                <span class="text-right"><span class="block font-semibold" x-text="pesos(p.precio)"></span><span class="text-xs" :class="p.stock > 0 ? 'text-emerald-700' : 'text-red-700'" x-text="'Stock ' + p.stock"></span></span>
                            </button></li>
                        </template>
                        <li x-show="!resultados.length" class="px-3 py-2 text-sm text-espresso-600">Sin resultados.</li>
                    </ul>
                </div>
                <div class="overflow-x-auto">
                    <table class="tabla">
                        <thead><tr><th>Producto</th><th class="num">Cant.</th><th class="num">Precio unit.</th><th class="num">Total</th><th></th></tr></thead>
                        <tbody>
                        <template x-for="(l, i) in lineas" :key="l.producto_id">
                            <tr>
                                <td><span class="font-mono text-xs text-espresso-600" x-text="l.codigo"></span><p x-text="l.descripcion"></p>
                                    <p class="text-xs text-red-700" x-show="Number(l.cantidad) > Number(l.stock)">Stock disponible: <span x-text="l.stock"></span></p>
                                    <input type="hidden" :name="`items[${i}][producto_id]`" :value="l.producto_id"></td>
                                <td class="num"><input type="number" step="1" min="1" :name="`items[${i}][cantidad]`" x-model="l.cantidad" class="input-sm w-20 text-right"></td>
                                <td class="num"><input data-pesos type="text" inputmode="decimal" :name="`items[${i}][precio_unitario]`" x-model="l.precio_unitario" class="input-sm w-28 text-right">
                                    <p class="text-xs text-amber-700" x-show="numPesos(l.precio_unitario) !== numPesos(l.precio_lista)">Lista: <span x-text="pesos(l.precio_lista)"></span></p></td>
                                <td class="num font-semibold" x-text="pesos(l.cantidad * numPesos(l.precio_unitario))"></td>
                                <td><button type="button" @click="quitar(i)" class="btn-icon" aria-label="Quitar"><x-icono n="x" class="size-4" /></button></td>
                            </tr>
                        </template>
                        <tr x-show="!lineas.length"><td colspan="5" class="py-8 text-center text-espresso-600">Busque un producto para empezar.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <aside class="card h-fit space-y-4 p-5 lg:sticky lg:top-20">
            <h2 class="card-t">Resumen</h2>
            <div class="flex justify-between text-sm"><span>Subtotal</span><span class="tabular-nums" x-text="pesos(subtotal)"></span></div>
            <div class="flex items-center justify-between gap-3 text-sm"><label for="descuento">Descuento</label><input data-pesos type="text" inputmode="decimal" id="descuento" name="descuento" x-model="descuento" class="input-sm w-32 text-right"></div>
            <div class="flex justify-between border-t border-crema-200 pt-3 text-xl font-semibold"><span>Total</span><span class="tabular-nums" x-text="pesos(total)"></span></div>
            @if (auth()->user()->rol === 'admin')
                <p class="text-xs text-espresso-600">Margen bruto: <span x-text="margen.toFixed(1) + ' %'"></span> (costo <span x-text="pesos(costo)"></span>)</p>
            @endif
            <div class="border-t border-crema-200 pt-3">
                <label>Pago recibido</label>
                <div class="mt-1 flex gap-2">
                    <input data-pesos type="text" inputmode="decimal" name="pago_monto" x-model="pagoMonto" class="input mt-0" placeholder="0">
                    <button type="button" class="btn-light btn-sm" @click="pagoMonto = miles(total)">Todo</button>
                </div>
                <select name="pago_metodo" class="input">@foreach (\App\Models\Pago::METODOS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                <p class="mt-1 text-xs text-espresso-600" x-show="pagoMonto && numPesos(pagoMonto) < total">Quedará saldo de <span x-text="pesos(total - numPesos(pagoMonto))"></span> (crédito).</p>
            </div>
            <div><label>Notas</label><textarea name="notas" rows="2" class="input"></textarea></div>
            <button class="btn-primary w-full" :disabled="!lineas.length || !clienteId">Registrar venta</button>
        </aside>
    </form>
</x-layouts.app>
