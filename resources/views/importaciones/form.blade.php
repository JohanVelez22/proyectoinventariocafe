@php $nuevo = ! $importacion->exists; @endphp
<x-layouts.app :titulo="$nuevo ? 'Nueva importación' : 'Parámetros de '.$importacion->numero">
    @if ($nuevo)<x-pasos :pasos="[['Factura y costos', 'Proveedor, moneda, TRM, flete y aranceles'], ['Líneas', 'Referencias, cantidades y precios de la factura'], ['Recibir mercancía', 'Entra al inventario con el costo puesto']]" :actual="1" />@endif
    <form method="POST" action="{{ $nuevo ? route('importaciones.store') : route('importaciones.update', $importacion) }}"
          class="space-y-6" x-data="{ metodo: '{{ old('metodo_flete', $importacion->metodo_flete) }}' }">
        @csrf @unless ($nuevo) @method('PUT') @endunless
        <section class="card p-5">
            <h2 class="card-t mb-4">Factura del proveedor</h2>
            <div class="grid gap-4 sm:grid-cols-4">
                <div class="sm:col-span-2"><label>Proveedor *</label>
                    <select name="proveedor_id" class="input" required>
                        <option value="">Seleccione…</option>
                        @foreach ($proveedores as $p)<option value="{{ $p->id }}" @selected(old('proveedor_id', $importacion->proveedor_id) == $p->id)>{{ $p->nombre }} ({{ $p->moneda }})</option>@endforeach
                    </select></div>
                <div><label>N.º factura</label><input name="factura_proveedor" value="{{ old('factura_proveedor', $importacion->factura_proveedor) }}" class="input"></div>
                <div><label>Fecha *</label><input type="date" name="fecha" value="{{ old('fecha', $importacion->fecha?->toDateString()) }}" class="input" required></div>
                <div><label>Guía / transportadora</label><input name="guia" value="{{ old('guia', $importacion->guia) }}" class="input" placeholder="DHL 123…"></div>
                <div><label>Peso neto (kg)</label><input type="number" step="0.001" min="0" name="peso_neto_kg" value="{{ old('peso_neto_kg', $importacion->peso_neto_kg) }}" class="input"></div>
            </div>
        </section>

        <section class="card p-5">
            <h2 class="card-t">Parámetros de costeo</h2>
            <p class="mb-4 mt-1 text-sm text-espresso-600">Equivalen a las columnas fijas del Excel (3800, ×1,1, ×1,19, envío). Al cambiarlos, todo el costeo se recalcula.</p>
            <div class="grid gap-4 sm:grid-cols-4">
                <div><label>Moneda</label><select name="moneda" class="input">@foreach (['EUR', 'USD', 'COP'] as $m)<option @selected(old('moneda', $importacion->moneda) === $m)>{{ $m }}</option>@endforeach</select></div>
                <div><label>TRM (pesos por 1 unidad) *</label><input data-pesos type="text" inputmode="decimal" name="trm" value="{{ old('trm', $importacion->trm) }}" class="input" required></div>
                <div><label>Arancel %</label><input type="number" step="0.01" min="0" name="arancel_pct" value="{{ old('arancel_pct', $importacion->arancel_pct) }}" class="input" required></div>
                <div><label>IVA importación %</label><input type="number" step="0.01" min="0" name="iva_pct" value="{{ old('iva_pct', $importacion->iva_pct) }}" class="input" required></div>
                <div class="sm:col-span-2"><label>Cómo se reparte el envío</label>
                    <select name="metodo_flete" x-model="metodo" class="input">
                        @foreach (\App\Models\Importacion::METODOS_FLETE as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select></div>
                <div x-show="metodo === 'prorrateo_peso' || metodo === 'prorrateo_valor'"><label>Flete de la factura ({{ $importacion->moneda ?? 'moneda' }})</label><input type="number" step="0.01" min="0" name="flete_moneda" value="{{ old('flete_moneda', $importacion->flete_moneda) }}" class="input"></div>
                <div x-show="metodo === 'tarifa_gramo'" x-cloak><label>Tarifa COP por gramo</label><input type="number" step="0.01" min="0" name="tarifa_gramo" value="{{ old('tarifa_gramo', $importacion->tarifa_gramo ?? 59) }}" class="input"></div>
                <div x-show="metodo === 'fijo_linea'" x-cloak><label>Envío fijo por línea (COP)</label><input data-pesos type="text" inputmode="decimal" name="fijo_linea_cop" value="{{ old('fijo_linea_cop', $importacion->fijo_linea_cop ?? 59000) }}" class="input"></div>
                <div><label>Otros costos nacionalización (COP)</label><input data-pesos type="text" inputmode="decimal" name="otros_costos_cop" value="{{ old('otros_costos_cop', $importacion->otros_costos_cop) }}" class="input"><p class="mt-1 text-xs text-espresso-600">Agencia, bodegaje… se reparten por valor.</p></div>
            </div>
            <div class="mt-4 flex flex-wrap gap-6">
                <label class="flex items-center gap-2 font-normal"><input type="hidden" name="iva_como_costo" value="0"><input type="checkbox" name="iva_como_costo" value="1" @checked(old('iva_como_costo', $importacion->iva_como_costo))> Sumar el IVA de importación al costo (como el Excel)</label>
                <label class="flex items-center gap-2 font-normal"><input type="hidden" name="actualizar_precios" value="0"><input type="checkbox" name="actualizar_precios" value="1" @checked(old('actualizar_precios', $importacion->actualizar_precios))> Actualizar precio público de los productos al recibir</label>
            </div>
        </section>
        <section class="card p-5"><label>Notas</label><textarea name="notas" rows="2" class="input">{{ old('notas', $importacion->notas) }}</textarea></section>
        <div class="acciones-form"><a href="{{ $nuevo ? route('importaciones.index') : route('importaciones.show', $importacion) }}" class="btn-light">Cancelar</a><button class="btn-primary">{{ $nuevo ? 'Crear y agregar líneas' : 'Guardar y recalcular' }}</button></div>
    </form>
</x-layouts.app>
