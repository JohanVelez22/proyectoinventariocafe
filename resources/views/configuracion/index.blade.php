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
            <button class="btn-primary">Guardar configuración</button>
        </form>

        <form method="POST" action="{{ route('configuracion.listas') }}" class="card h-fit p-5">
            @csrf @method('PUT')
            <h2 class="card-t">Listas de precio por tipo de cliente</h2>
            <p class="mt-1 text-sm text-espresso-600">Precio de la lista = precio público × (1 + ajuste). Nunca baja del costo + margen mínimo ni supera el precio máximo del producto.</p>
            <table class="tabla mt-4">
                <thead><tr><th>Lista</th><th class="num">Ajuste %</th><th class="num">Margen mín. %</th></tr></thead>
                <tbody>
                @foreach ($listas as $l)
                    <tr>
                        <td><input name="listas[{{ $l->id }}][nombre]" value="{{ $l->nombre }}" class="input-sm w-full"><p class="mt-1 font-mono text-xs text-espresso-600">{{ $l->codigo }}</p></td>
                        <td class="num"><input type="number" step="0.5" name="listas[{{ $l->id }}][ajuste_pct]" value="{{ $l->ajuste_pct + 0 }}" class="input-sm w-20 text-right"></td>
                        <td class="num"><input type="number" step="0.5" min="0" name="listas[{{ $l->id }}][margen_minimo_pct]" value="{{ $l->margen_minimo_pct + 0 }}" class="input-sm w-20 text-right"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @php $ej = app(\App\Services\PrecioService::class); @endphp
            <p class="mt-4 text-xs text-espresso-600">Ejemplo con costo $100.000 y público $175.000:
                @foreach ($listas as $l){{ $l->nombre }} {{ F::pesos($ej->calcular(175000, 100000, $l->ajuste_pct, $l->margen_minimo_pct)) }}{{ $loop->last ? '.' : ' · ' }}@endforeach</p>
            <button class="btn-primary mt-4">Guardar listas</button>
        </form>
    </div>
</x-layouts.app>
