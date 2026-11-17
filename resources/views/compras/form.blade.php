@php $nueva = ! $compra->exists; @endphp
<x-layouts.app :titulo="$nueva ? 'Nueva compra' : 'Editar '.$compra->numero">
    @if ($nueva)<x-pasos :pasos="[['Datos de la factura', 'Proveedor, fecha, forma de pago e IVA'], ['Artículos', 'Código o artículo nuevo, cantidad y costo o valor'], ['Recibir mercancía', 'Entra al inventario y a caja o cuentas por pagar']]" :actual="1" />@endif
    <form method="POST" action="{{ $nueva ? route('compras.store') : route('compras.update', $compra) }}" class="card space-y-4 p-5">
        @csrf @unless ($nueva) @method('PUT') @endunless
        <div class="grid gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2"><label>Proveedor *</label>
                <select name="proveedor_id" class="input" required><option value="">Seleccione…</option>
                    @foreach ($proveedores as $p)<option value="{{ $p->id }}" @selected(old('proveedor_id', $compra->proveedor_id) == $p->id)>{{ $p->nombre }}{{ $p->tipo === 'internacional' ? ' (internacional)' : '' }}</option>@endforeach
                </select></div>
            <div><label>N.º factura</label><input name="factura_proveedor" value="{{ old('factura_proveedor', $compra->factura_proveedor) }}" class="input"></div>
            <div><label>Fecha *</label><input type="date" name="fecha" value="{{ old('fecha', $compra->fecha?->toDateString()) }}" class="input" required></div>
            <div><label>Forma de pago</label><select name="forma_pago" class="input"><option value="contado" @selected(old('forma_pago', $compra->forma_pago) === 'contado')>Contado (sale de caja al recibir)</option><option value="credito" @selected(old('forma_pago', $compra->forma_pago) === 'credito')>Crédito (cuenta por pagar)</option></select></div>
            <div><label>Método de pago</label><select name="metodo" class="input">@foreach (\App\Models\Pago::METODOS as $k => $v)<option value="{{ $k }}" @selected(old('metodo', $compra->metodo) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label>IVA de la factura</label><select name="iva_pct" class="input">@foreach ([19 => '19 %', 5 => '5 %', 0 => 'Sin IVA'] as $k => $v)<option value="{{ $k }}" @selected((float) old('iva_pct', $compra->iva_pct) == $k)>{{ $v }}</option>@endforeach</select></div>
            <div class="flex items-end pb-2.5"><label class="flex items-center gap-2 font-normal"><input type="hidden" name="actualizar_precios" value="0"><input type="checkbox" name="actualizar_precios" value="1" @checked(old('actualizar_precios', $compra->actualizar_precios))> Recalcular precio público</label></div>
        </div>
        <div><label>Notas</label><textarea name="notas" rows="2" class="input">{{ old('notas', $compra->notas) }}</textarea></div>
        <p class="text-xs text-espresso-600">El IVA entra al costo del inventario solo si así está configurado (Configuración → "El IVA hace parte del costo"), igual que en las importaciones.</p>
        <div class="acciones-form"><a href="{{ $nueva ? route('compras.index') : route('compras.show', $compra) }}" class="btn-light">Cancelar</a><button class="btn-primary">{{ $nueva ? 'Siguiente: agregar artículos' : 'Guardar' }}</button></div>
    </form>
</x-layouts.app>
