@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Configuración">
    <div class="grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('configuracion.guardar') }}" class="card space-y-4 p-5">
            @csrf @method('PUT')
            <h2 class="card-t">Empresa</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><label>Razón social</label><input name="empresa_nombre" value="{{ $config['empresa_nombre'] }}" class="input" required></div>
                <div><label>NIT</label><input name="empresa_nit" value="{{ $config['empresa_nit'] }}" class="input"></div>
                <div><label>Teléfono</label><input name="empresa_telefono" value="{{ $config['empresa_telefono'] }}" class="input"></div>
                <div class="sm:col-span-2"><label>Dirección</label><input name="empresa_direccion" value="{{ $config['empresa_direccion'] }}" class="input"></div>
            </div>

            <h2 class="card-t pt-2">Costeo de importaciones (valores por defecto)</h2>
            <div class="grid gap-4 sm:grid-cols-4">
                <div><label>TRM EUR</label><input data-pesos type="text" inputmode="decimal" name="trm_eur" value="{{ $config['trm_eur'] }}" class="input" required></div>
                <div><label>TRM USD</label><input data-pesos type="text" inputmode="decimal" name="trm_usd" value="{{ $config['trm_usd'] }}" class="input" required></div>
                <div><label>Arancel %</label><input type="number" step="0.01" name="arancel_pct" value="{{ $config['arancel_pct'] }}" class="input" required></div>
                <div><label>IVA %</label><input type="number" step="0.01" name="iva_pct" value="{{ $config['iva_pct'] }}" class="input" required></div>
            </div>
            <label class="flex items-center gap-2 font-normal"><input type="checkbox" name="iva_como_costo" value="1" @checked($config['iva_como_costo'])> El IVA de importación hace parte del costo (desmarque si la empresa lo descuenta como responsable de IVA)</label>

            <h2 class="card-t pt-2">Regla de ganancia (columnas GANANCIA y OTROS GASTOS)</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label>Factor ganancia</label><input type="number" step="0.01" name="factor_ganancia" value="{{ $config['factor_ganancia'] }}" class="input" required></div>
                <div><label>Factor otros gastos</label><input type="number" step="0.01" name="factor_gastos" value="{{ $config['factor_gastos'] }}" class="input" required></div>
                <div><label>Redondear precios a</label><select name="redondeo" class="input">@foreach ([1, 10, 50, 100, 500, 1000] as $r)<option value="{{ $r }}" @selected($config['redondeo'] == $r)>{{ F::pesos($r) }}</option>@endforeach</select></div>
                <p class="kpi-l pt-1 sm:col-span-3">Piezas de costo alto (molinos, motores)</p>
                <div><label>Costo alto desde (COP)</label><input data-pesos type="text" inputmode="decimal" name="umbral_costo_alto" value="{{ $config['umbral_costo_alto'] }}" class="input" required></div>
                <div><label>Factor ganancia alto</label><input type="number" step="0.01" name="factor_ganancia_alto" value="{{ $config['factor_ganancia_alto'] }}" class="input" required></div>
                <div><label>Factor gastos alto</label><input type="number" step="0.01" name="factor_gastos_alto" value="{{ $config['factor_gastos_alto'] }}" class="input" required></div>
                <p class="kpi-l pt-1 sm:col-span-3">Taller e impresión</p>
                <div><label>Garantía taller (días)</label><input type="number" name="garantia_dias" value="{{ $config['garantia_dias'] }}" class="input" required></div>
                <div><label>Impresión predeterminada</label><select name="formato_impresion" class="input">
                    <option value="estandar" @selected($config['formato_impresion'] !== 'pos')>Estándar (carta)</option>
                    <option value="pos" @selected($config['formato_impresion'] === 'pos')>Tirilla POS 80 mm</option></select></div>
            </div>
            <div class="acciones-form"><button class="btn-primary">Guardar configuración</button></div>
        </form>

        <form method="POST" action="{{ route('configuracion.listas') }}" class="card h-fit p-5">
            @csrf @method('PUT')
            <h2 class="card-t">Listas de precio por tipo de cliente</h2>
            <p class="mt-1 text-sm text-espresso-600">Precio de la lista = precio público × (1 + ajuste). Nunca baja del costo + margen mínimo ni supera el precio máximo del producto.</p>
            @php $ej = app(\App\Services\PrecioService::class); @endphp
            {{-- Escritorio: una fila por lista (código encima del nombre, valores alineados). Celular: el nombre arriba y los valores debajo en tres columnas. --}}
            <div class="mt-4 space-y-3">
                <div class="hidden grid-cols-[minmax(11rem,1fr)_4.5rem_4.5rem_6rem] gap-x-2 sm:grid">
                    <span class="kpi-l">Lista</span><span class="kpi-l text-right whitespace-nowrap">Ajuste %</span><span class="kpi-l text-right whitespace-nowrap" title="Margen mínimo sobre el costo">Margen %</span><span class="kpi-l text-right">Ejemplo</span>
                </div>
                @foreach ($listas as $l)
                    <div class="grid grid-cols-3 items-end gap-x-2 gap-y-1.5 border-b border-crema-200/60 pb-3 last:border-0 sm:grid-cols-[minmax(11rem,1fr)_4.5rem_4.5rem_6rem] sm:border-0 sm:pb-0">
                        <label class="col-span-3 block sm:col-span-1">
                            <span class="mb-1 block font-mono text-[0.7rem] font-semibold tracking-wide text-espresso-600">{{ $l->codigo }}</span>
                            <input name="listas[{{ $l->id }}][nombre]" value="{{ $l->nombre }}" class="input-sm w-full" aria-label="Nombre de la lista {{ $l->codigo }}">
                        </label>
                        <label class="block"><span class="kpi-l mb-1 block sm:hidden">Ajuste %</span>
                            <input type="number" step="0.5" name="listas[{{ $l->id }}][ajuste_pct]" value="{{ $l->ajuste_pct + 0 }}" class="input-sm w-full text-right" aria-label="Ajuste % de {{ $l->nombre }}"></label>
                        <label class="block"><span class="kpi-l mb-1 block sm:hidden">Margen %</span>
                            <input type="number" step="0.5" min="0" name="listas[{{ $l->id }}][margen_minimo_pct]" value="{{ $l->margen_minimo_pct + 0 }}" class="input-sm w-full text-right" aria-label="Margen mínimo % de {{ $l->nombre }}"></label>
                        <span class="block text-right"><span class="kpi-l mb-1 block sm:hidden">Ejemplo</span>
                            <span class="block pb-1.5 text-sm font-semibold tabular-nums text-espresso-900">{{ F::pesos($ej->calcular(175000, 100000, $l->ajuste_pct, $l->margen_minimo_pct)) }}</span></span>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-espresso-600">Margen %: ganancia mínima sobre el costo; el precio de la lista nunca baja de ahí. Ejemplo: repuesto con costo de $100.000 y precio público de $175.000.</p>
            <div class="acciones-form mt-4"><button class="btn-primary">Guardar listas</button></div>
        </form>
    </div>
</x-layouts.app>
