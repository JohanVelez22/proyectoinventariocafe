@php use App\Support\Formato as F; $abierta = $orden->abierta; $admin = auth()->user()->rol === 'admin'; @endphp
<x-layouts.app :titulo="'Orden '.$orden->numero">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('ordenes.index') }}" class="link text-sm">← Órdenes</a>
        <x-estado :estado="$orden->estado" class="text-sm" />
        <span class="badge bg-crema-200 text-espresso-700">{{ $orden->tipo_nombre }}</span>
        @if ($orden->prioridad === 'alta')<span class="badge bg-red-100 text-red-700">Prioridad alta</span>@endif
        @if ($orden->ordenOriginal)<a href="{{ route('ordenes.show', $orden->ordenOriginal) }}" class="badge bg-violet-100 text-violet-800">Reingreso en garantía de {{ $orden->ordenOriginal->numero }}</a>@endif
        <span class="text-sm text-espresso-600">Código de consulta: <b class="font-mono tracking-wider">{{ $orden->codigo_consulta }}</b></span>
        <div class="acciones-encabezado ml-auto flex flex-wrap justify-end gap-2">
            <x-historial modulo="orden" :id="$orden->id" />
            <x-imprimir :url="route('ordenes.imprimir', $orden)" />
            <a href="{{ route('ordenes.pdf', $orden) }}" class="btn-light btn-sm"><x-icono n="pdf" class="size-4" /> PDF</a>
            <a href="{{ route('ordenes.edit', $orden) }}" class="btn-light btn-sm"><x-icono n="editar" class="size-4" /> Editar</a>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Máquina y cliente --}}
            <section class="card grid gap-4 p-5 sm:grid-cols-2">
                <div>
                    <p class="kpi-l">Máquina</p>
                    <p class="mt-1 text-lg font-semibold"><a href="{{ route('maquinas.show', $orden->maquina) }}" class="link">{{ $orden->maquina->marca }} {{ $orden->maquina->modelo }}</a></p>
                    <p class="text-sm text-espresso-600">{{ $orden->maquina->tipo_nombre }}{{ $orden->maquina->serie ? ' · S/N '.$orden->maquina->serie : '' }}{{ $orden->maquina->grupos ? ' · '.$orden->maquina->grupos.' grupos' : '' }}{{ $orden->maquina->voltaje ? ' · '.$orden->maquina->voltaje : '' }}</p>
                </div>
                <div>
                    <p class="kpi-l">Cliente</p>
                    <p class="mt-1 font-semibold"><a href="{{ route('clientes.show', $orden->cliente) }}" class="link">{{ $orden->cliente->nombre }}</a></p>
                    @php
                        $maq = trim($orden->maquina->marca.' '.$orden->maquina->modelo);
                        $msj = $orden->estado === 'lista'
                            ? "Hola {$orden->cliente->nombre}, le saludamos de ".\App\Support\Telefono::empresa().". Su {$maq} (orden {$orden->numero}) ya está lista para entregar.".($orden->saldo > 0 ? ' Saldo pendiente: '.F::pesos($orden->saldo).'.' : '')." Puede consultar el estado con el código {$orden->codigo_consulta} en ".route('consulta')
                            : "Hola {$orden->cliente->nombre}, le saludamos de ".\App\Support\Telefono::empresa()." sobre su {$maq} (orden {$orden->numero}). Estado actual: ".(\App\Models\OrdenServicio::ESTADOS[$orden->estado] ?? $orden->estado).". Consulte el avance con el código {$orden->codigo_consulta} en ".route('consulta');
                    @endphp
                    <p class="flex flex-wrap items-center gap-x-1.5 text-sm text-espresso-600"><x-telefono :numero="$orden->cliente->telefono" :mensaje="$msj" vacio="Sin teléfono" /></p>
                    <p class="text-xs text-espresso-600">Precios: {{ $orden->listaPrecio->nombre }}</p>
                </div>
                <div class="sm:col-span-2 grid gap-4 border-t border-crema-100 pt-4 sm:grid-cols-3 text-sm">
                    <div><p class="kpi-l">Ingreso</p><p>{{ $orden->fecha_ingreso->format('d/m/Y') }}</p></div>
                    <div><p class="kpi-l">Entrega estimada</p><p class="{{ $abierta && $orden->fecha_estimada?->isPast() ? 'font-semibold text-red-700' : '' }}">{{ $orden->fecha_estimada?->format('d/m/Y') ?? '—' }}</p></div>
                    <div><p class="kpi-l">Técnico</p><p>{{ $orden->tecnico?->nombre ?? 'Sin asignar' }}</p></div>
                </div>
                <div class="sm:col-span-2 space-y-2 text-sm">
                    <p><span class="kpi-l">Falla reportada:</span> {{ $orden->falla_reportada }}</p>
                    @if ($orden->accesorios_recibidos)<p><span class="kpi-l">Accesorios:</span> {{ $orden->accesorios_recibidos }}</p>@endif
                    @if ($orden->diagnostico)<p><span class="kpi-l">Diagnóstico:</span> {{ $orden->diagnostico }}</p>@endif
                    @if ($orden->trabajo_realizado)<p><span class="kpi-l">Trabajo realizado:</span> {{ $orden->trabajo_realizado }}</p>@endif
                    @if ($orden->recomendaciones)<p><span class="kpi-l">Recomendaciones:</span> {{ $orden->recomendaciones }}</p>@endif
                </div>
            </section>

            {{-- Mano de obra --}}
            <section class="card">
                <div class="card-h"><h2 class="card-t">Mano de obra</h2><span class="font-semibold">{{ F::pesos($orden->total_mano_obra) }}</span></div>
                <table class="tabla">
                    <tbody>
                    @forelse ($orden->trabajos as $t)
                        <tr><td>{{ $t->descripcion }}<p class="text-xs text-espresso-600">{{ $t->tecnico?->nombre }}</p></td><td class="num">{{ F::num($t->cantidad, 2) }} × {{ F::pesos($t->valor_unitario) }}</td><td class="num font-semibold">{{ F::pesos($t->total) }}</td>
                            <td class="w-8">@if ($abierta)<form method="POST" action="{{ route('ordenes.trabajos.destroy', [$orden, $t]) }}">@csrf @method('DELETE')<button class="btn-icon" title="Quitar" aria-label="Quitar"><x-icono n="x" class="size-4" /></button></form>@endif</td></tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-espresso-600">Sin mano de obra registrada.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                @if ($abierta)
                    <form method="POST" action="{{ route('ordenes.trabajos.store', $orden) }}" x-data="{ tarifas: @js($servicios->pluck('tarifa', 'id')), sid: '', valor: '' }"
                          class="grid gap-2 border-t border-crema-200 p-4 sm:grid-cols-[1fr_1fr_5rem_8rem_auto] sm:items-end">
                        @csrf
                        <div><label class="text-xs">Servicio del catálogo</label><select name="servicio_id" x-model="sid" @change="valor = tarifas[sid] != null ? miles(tarifas[sid]) : ''" class="input"><option value="">Otro (escribir)</option>@foreach ($servicios as $s)<option value="{{ $s->id }}">{{ $s->nombre }} · {{ F::pesos($s->tarifa) }}</option>@endforeach</select></div>
                        <div><label class="text-xs">Descripción</label><input name="descripcion" class="input" :placeholder="sid ? 'Igual al servicio' : 'Ej. Cambio de manguera'"></div>
                        <div><label class="text-xs">Cant./h</label><input name="cantidad" type="number" step="0.5" min="0.5" value="1" class="input"></div>
                        <div><label class="text-xs">Valor unit.</label><input data-pesos type="text" inputmode="decimal" name="valor_unitario" x-model="valor" class="input"></div>
                        <input type="hidden" name="tecnico_id" value="{{ $orden->tecnico_id }}">
                        <button class="btn-dark">Agregar</button>
                    </form>
                @endif
            </section>

            {{-- Repuestos --}}
            <section class="card">
                <div class="card-h"><h2 class="card-t">Repuestos</h2><span class="font-semibold">{{ F::pesos($orden->total_repuestos) }}</span></div>
                <table class="tabla">
                    <tbody>
                    @forelse ($orden->repuestos as $r)
                        <tr><td class="font-mono text-xs"><a href="{{ route('productos.show', $r->producto_id) }}" class="link">{{ $r->producto->codigo }}</a></td><td>{{ $r->descripcion }}</td>
                            <td class="num">{{ F::num($r->cantidad, 2) }} × {{ F::pesos($r->precio_unitario) }}</td><td class="num font-semibold">{{ F::pesos($r->total) }}</td>
                            <td class="w-8">@if ($abierta)<form method="POST" action="{{ route('ordenes.repuestos.destroy', [$orden, $r]) }}" data-titulo="¿Devolver el repuesto?" data-confirmar="Se quita de la orden y vuelve al inventario.">@csrf @method('DELETE')<button class="btn-icon" title="Devolver al inventario" aria-label="Devolver al inventario"><x-icono n="x" class="size-4" /></button></form>@endif</td></tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-center text-espresso-600">Sin repuestos.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                @if ($abierta)
                    <form method="POST" action="{{ route('ordenes.repuestos.store', $orden) }}" class="relative border-t border-crema-200 p-4"
                          x-data="{ q: '', res: [], sel: null, abierto: false, async buscar() { if (this.q.length < 2) { this.res = []; return; } const r = await fetch(`/buscar/productos?lista={{ $orden->lista_precio_id }}&q=${encodeURIComponent(this.q)}`); this.res = await r.json(); this.abierto = true; this.$nextTick(() => window.verLista(this.$root.querySelector('.lista-busqueda'))); } }"
                          @click.outside="abierto=false">
                        @csrf
                        <input type="hidden" name="producto_id" :value="sel?.id">
                        <div class="grid gap-2 sm:grid-cols-[1fr_5rem_8rem_auto] sm:items-end">
                            <div><label class="text-xs">Buscar repuesto (precio según {{ $orden->listaPrecio->nombre }})</label>
                                <input x-model="q" @input.debounce.250ms="sel=null; buscar()" class="input" placeholder="Código o descripción" autocomplete="off"></div>
                            <div><label class="text-xs">Cant.</label><input name="cantidad" type="number" step="1" min="1" value="1" class="input"></div>
                            <div><label class="text-xs">Precio unit.</label><input data-pesos type="text" inputmode="decimal" name="precio_unitario" :value="sel ? miles(sel.precio) : ''" class="input" placeholder="Lista"></div>
                            <button class="btn-dark" :disabled="!sel">Agregar</button>
                        </div>
                        <ul x-show="abierto && res.length" x-cloak class="lista-busqueda inset-x-4">
                            <template x-for="p in res" :key="p.id">
                                <li><button type="button" @click="sel=p; q=p.codigo+' · '+p.descripcion; abierto=false">
                                    <span class="min-w-0"><span class="codigo" x-text="p.codigo"></span><span class="descripcion" x-text="p.descripcion"></span></span>
                                    <span class="valores"><span class="block font-semibold" x-text="pesos(p.precio)"></span><span class="text-xs" :class="p.stock > 0 ? 'text-emerald-700' : 'text-red-700'" x-text="'Stock ' + p.stock"></span></span>
                                </button></li>
                            </template>
                        </ul>
                        <p class="mt-2 text-xs text-espresso-600">El repuesto se descuenta del inventario al agregarlo; si lo quita, vuelve al stock.</p>
                    </form>
                @endif
            </section>

            <x-galeria :modelo="$orden" tipo="orden" :etapas="true" titulo="Fotos del equipo (antes · durante · después)" />

            {{-- Bitácora --}}
            <section class="card">
                <div class="card-h"><h2 class="card-t">Bitácora: todo lo que se ha hecho</h2></div>
                <form method="POST" action="{{ route('ordenes.nota', $orden) }}" class="flex gap-2 border-b border-crema-200 p-4">
                    @csrf
                    <input name="detalle" class="input mt-0" placeholder="Agregar nota (llamada al cliente, prueba realizada, observación…)" required>
                    <button class="btn-light">Anotar</button>
                </form>
                <ol class="divide-y divide-crema-100 text-sm">
                    @foreach ($orden->eventos as $e)
                        <li class="flex gap-3 px-5 py-3">
                            <span class="mt-0.5 badge h-fit w-[4.75rem] shrink-0 justify-center {{ ['estado' => 'bg-sky-100 text-sky-800', 'repuesto' => 'bg-amber-100 text-amber-800', 'trabajo' => 'bg-violet-100 text-violet-800', 'pago' => 'bg-emerald-100 text-emerald-800'][$e->tipo] ?? 'bg-slate-100 text-slate-700' }}">{{ ucfirst($e->tipo) }}</span>
                            <div class="min-w-0 flex-1"><p>{{ $e->detalle }}</p><p class="text-xs text-espresso-600">{{ $e->created_at->format('d/m/Y H:i') }} · {{ $e->user?->name ?? 'Sistema' }}</p></div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        {{-- Columna derecha: totales, estado y pagos --}}
        <div class="space-y-6">
            <section class="card p-5">
                <h2 class="card-t">Cuenta</h2>
                <dl class="mt-3 space-y-1 text-sm">
                    <div class="flex justify-between"><dt>Mano de obra</dt><dd class="tabular-nums">{{ F::pesos($orden->total_mano_obra) }}</dd></div>
                    <div class="flex justify-between"><dt>Repuestos</dt><dd class="tabular-nums">{{ F::pesos($orden->total_repuestos) }}</dd></div>
                    @if ($orden->descuento > 0)<div class="flex justify-between"><dt>Descuento</dt><dd class="tabular-nums">−{{ F::pesos($orden->descuento) }}</dd></div>@endif
                    <div class="flex justify-between border-t border-crema-200 pt-2 text-lg font-semibold"><dt>Total</dt><dd class="tabular-nums">{{ F::pesos($orden->total) }}</dd></div>
                    <div class="flex justify-between"><dt>Abonado</dt><dd class="tabular-nums">{{ F::pesos($orden->pagado) }}</dd></div>
                    <div class="flex justify-between font-semibold {{ $orden->saldo > 0 ? 'text-red-700' : 'text-emerald-700' }}"><dt>Saldo</dt><dd class="tabular-nums">{{ F::pesos($orden->saldo) }}</dd></div>
                    @if ($admin)<div class="flex justify-between text-xs text-espresso-600"><dt>Costo repuestos</dt><dd>{{ F::pesos($orden->costo_repuestos) }}</dd></div>@endif
                </dl>
                @if ($orden->garantia_hasta)<p class="mt-3 rounded-lg px-3 py-2 text-sm {{ $orden->en_garantia ? 'bg-emerald-50 text-emerald-800' : 'bg-crema-100 text-espresso-600' }}">Garantía {{ $orden->en_garantia ? 'vigente' : 'vencida' }} hasta {{ $orden->garantia_hasta->format('d/m/Y') }}</p>@endif
            </section>

            @if ($abierta)
                <section class="card p-5">
                    <h2 class="card-t">Cambiar estado</h2>
                    <form method="POST" action="{{ route('ordenes.estado', $orden) }}" class="mt-3 space-y-2" x-data="{ estado: '' }" x-init="estado = $el.querySelector('select').value" @change="estado = $event.target.value ?? estado"
                          :data-confirmar="estado === 'cancelada' ? 'Los repuestos vuelven al inventario y los abonos se anulan.' : (estado === 'entregada' ? 'Se cierra la orden, empieza la garantía y ya no se podrá modificar.' : null)"
                          :data-titulo="estado === 'cancelada' ? '¿Cancelar la orden?' : '¿Entregar la máquina?'" :data-peligro="estado === 'cancelada' ? '' : null">
                        @csrf
                        @php
                            $claves = array_keys(\App\Models\OrdenServicio::ESTADOS);
                            $siguiente = $claves[array_search($orden->estado, $claves) + 1] ?? null;
                            $siguiente = $orden->estado === 'en_reparacion' ? 'lista' : $siguiente;
                        @endphp
                        <select name="estado" class="input">
                            @foreach (\App\Models\OrdenServicio::ESTADOS as $k => $v)@if ($k !== $orden->estado)<option value="{{ $k }}" @selected($k === $siguiente)>{{ $v }}</option>@endif @endforeach
                        </select>
                        <input name="nota" class="input" placeholder="Nota (opcional)">
                        <button class="btn-primary w-full">Actualizar estado</button>
                    </form>
                </section>
            @endif

            <section class="card">
                <div class="card-h"><h2 class="card-t">Abonos</h2></div>
                <ul class="divide-y divide-crema-100 text-sm">
                    @forelse ($orden->pagos as $p)
                        <x-pago :pago="$p" />
                    @empty
                        <li class="px-5 py-3 text-espresso-600">Sin abonos.</li>
                    @endforelse
                </ul>
                @if ($orden->saldo > 0)
                    <form method="POST" action="{{ route('ordenes.pagos.store', $orden) }}" class="grid grid-cols-2 gap-2 border-t border-crema-200 p-4">
                        @csrf
                        <input data-pesos type="text" inputmode="decimal" name="monto" value="{{ $orden->saldo }}" class="input mt-0" required>
                        <select name="metodo" class="input mt-0">@foreach (\App\Models\Pago::METODOS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                        <input name="referencia" class="input col-span-2 mt-0" placeholder="Referencia (opcional)">
                        <button class="btn-dark col-span-2">Registrar abono</button>
                    </form>
                @endif
            </section>

            @if ($historial->isNotEmpty())
                <section class="card">
                    <div class="card-h"><h2 class="card-t">Historial de esta máquina</h2></div>
                    <ul class="divide-y divide-crema-100 text-sm">
                        @foreach ($historial as $h)
                            <li class="flex justify-between gap-2 px-5 py-2"><a href="{{ route('ordenes.show', $h) }}" class="link">{{ $h->numero }}</a><span class="text-espresso-600">{{ $h->fecha_ingreso->format('d/m/Y') }}</span><x-estado :estado="$h->estado" /></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-layouts.app>
