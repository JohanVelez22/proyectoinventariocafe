@php $nuevo = ! $producto->exists; @endphp
<x-layouts.app :titulo="$nuevo ? 'Nuevo producto' : 'Editar '.$producto->codigo">
    <form method="POST" action="{{ $nuevo ? route('productos.store') : route('productos.update', $producto) }}" class="space-y-6">
        @csrf @unless ($nuevo) @method('PUT') @endunless
        <section class="card p-5">
            <h2 class="card-t mb-4">Identificación</h2>
            <div class="grid gap-4 sm:grid-cols-4">
                <div><label>Código *</label><input name="codigo" value="{{ old('codigo', $producto->codigo) }}" class="input font-mono" required></div>
                <div class="sm:col-span-3"><label>Descripción *</label><input name="descripcion" value="{{ old('descripcion', $producto->descripcion) }}" class="input" required></div>
                <div><label>Categoría</label>
                    <select name="categoria_id" class="input"><option value="">Sin categoría</option>@foreach ($categorias as $c)<option value="{{ $c->id }}" @selected(old('categoria_id', $producto->categoria_id) == $c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
                <div><label>o nueva categoría</label><input name="nueva_categoria" value="{{ old('nueva_categoria') }}" class="input"></div>
                <div><label>Proveedor</label>
                    <select name="proveedor_id" class="input"><option value="">Sin proveedor</option>@foreach ($proveedores as $p)<option value="{{ $p->id }}" @selected(old('proveedor_id', $producto->proveedor_id) == $p->id)>{{ $p->nombre }}</option>@endforeach</select></div>
                <div><label>Marca / máquina compatible</label><input name="marca_compatible" value="{{ old('marca_compatible', $producto->marca_compatible) }}" class="input" placeholder="Cimbali, Astoria…"></div>
                <div><label>Unidad</label><select name="unidad" class="input">@foreach (['UND', 'MT', 'KIT', 'PAR', 'JGO'] as $u)<option @selected(old('unidad', $producto->unidad) === $u)>{{ $u }}</option>@endforeach</select></div>
                <div><label>Ubicación</label><input name="ubicacion" value="{{ old('ubicacion', $producto->ubicacion) }}" class="input" placeholder="Estante A3"></div>
                <div><label>Peso unitario (g)</label><input name="peso_g" type="number" min="0" value="{{ old('peso_g', $producto->peso_g) }}" class="input"><p class="mt-1 text-xs text-espresso-600">Sirve para prorratear el flete.</p></div>
                <div><label>Stock mínimo</label><input name="stock_minimo" type="number" step="0.01" min="0" value="{{ old('stock_minimo', $producto->stock_minimo) }}" class="input" required></div>
                @if ($nuevo)
                    <div><label>Stock inicial</label><input name="stock_inicial" type="number" step="0.01" min="0" value="{{ old('stock_inicial', 0) }}" class="input"></div>
                    <div><label>Costo unitario inicial (COP)</label><input data-pesos type="text" inputmode="decimal" name="costo_inicial" value="{{ old('costo_inicial', 0) }}" class="input"></div>
                @endif
            </div>
            <div class="mt-4 flex gap-6">
                <label class="flex items-center gap-2 font-normal"><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo', $producto->activo ?? true))> Activo</label>
                <label class="flex items-center gap-2 font-normal"><input type="hidden" name="es_servicio" value="0"><input type="checkbox" name="es_servicio" value="1" @checked(old('es_servicio', $producto->es_servicio))> No maneja stock</label>
            </div>
        </section>

        <section class="card p-5">
            <h2 class="card-t">Precios</h2>
            <p class="mb-4 mt-1 text-sm text-espresso-600">El precio público lo calcula cada importación (costo × ganancia × otros gastos). Las demás listas se derivan de él; escriba un valor solo si quiere fijar un precio manual para esa lista.</p>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label>Precio público</label><input data-pesos type="text" inputmode="decimal" name="precio_publico" value="{{ old('precio_publico', $producto->precio_publico) }}" class="input"></div>
                <div><label>Posible venta</label><input data-pesos type="text" inputmode="decimal" name="precio_sugerido" value="{{ old('precio_sugerido', $producto->precio_sugerido) }}" class="input"></div>
                <div><label>Precio máximo</label><input data-pesos type="text" inputmode="decimal" name="precio_maximo" value="{{ old('precio_maximo', $producto->precio_maximo) }}" class="input"></div>
                @foreach ($listas as $l)
                    <div><label>Manual · {{ $l->nombre }}</label><input data-pesos type="text" inputmode="decimal" name="precios[{{ $l->id }}]" type="number" step="1" min="0" value="{{ old('precios.'.$l->id, $producto->precios?->firstWhere('lista_precio_id', $l->id)?->precio) }}" class="input" placeholder="Automático"></div>
                @endforeach
            </div>
        </section>

        <div class="acciones-form"><a href="{{ $nuevo ? route('productos.index') : route('productos.show', $producto) }}" class="btn-light">Cancelar</a><button class="btn-primary">Guardar</button></div>
    </form>
</x-layouts.app>
