@php $nuevo = ! $proveedor->exists; @endphp
<x-layouts.app :titulo="$nuevo ? 'Nuevo proveedor' : $proveedor->nombre">
    <form method="POST" action="{{ $nuevo ? route('proveedores.store') : route('proveedores.update', $proveedor) }}" class="card space-y-4 p-5">
        @csrf @unless ($nuevo) @method('PUT') @endunless
        <div class="grid gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2"><label>Nombre *</label><input name="nombre" value="{{ old('nombre', $proveedor->nombre) }}" class="input" required></div>
            <div><label>NIT / VAT</label><input name="documento" value="{{ old('documento', $proveedor->documento) }}" class="input"></div>
            <div><label>Tipo</label><select name="tipo" class="input"><option value="internacional">Internacional</option><option value="nacional" @selected(old('tipo', $proveedor->tipo) === 'nacional')>Nacional</option></select></div>
            <div><label>País</label><input name="pais" value="{{ old('pais', $proveedor->pais) }}" class="input"></div>
            <div><label>Ciudad</label><input name="ciudad" value="{{ old('ciudad', $proveedor->ciudad) }}" class="input"></div>
            <div><label>Moneda de compra</label><select name="moneda" class="input">@foreach (['EUR', 'USD', 'COP'] as $m)<option @selected(old('moneda', $proveedor->moneda) === $m)>{{ $m }}</option>@endforeach</select></div>
            <div><label>Contacto</label><input name="contacto" value="{{ old('contacto', $proveedor->contacto) }}" class="input"></div>
            <div><label>Teléfono</label><input name="telefono" value="{{ old('telefono', $proveedor->telefono) }}" class="input"></div>
            <div><label>Correo</label><input type="email" name="email" value="{{ old('email', $proveedor->email) }}" class="input"></div>
            <div class="sm:col-span-2"><label>Sitio web</label><input name="sitio_web" value="{{ old('sitio_web', $proveedor->sitio_web) }}" class="input"></div>
        </div>
        <div><label>Notas (condiciones de pago, envío…)</label><textarea name="notas" rows="2" class="input">{{ old('notas', $proveedor->notas) }}</textarea></div>
        <label class="flex items-center gap-2 font-normal"><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo', $proveedor->activo ?? true))> Activo</label>
        <div class="acciones-form"><a href="{{ route('proveedores.index') }}" class="btn-light">Cancelar</a><button class="btn-primary">Guardar</button></div>
    </form>
</x-layouts.app>
