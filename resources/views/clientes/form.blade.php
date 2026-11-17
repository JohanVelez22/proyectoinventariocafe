@php $nuevo = ! $cliente->exists; @endphp
<x-layouts.app :titulo="$nuevo ? 'Nuevo cliente' : 'Editar cliente'">
    <form method="POST" action="{{ $nuevo ? route('clientes.store') : route('clientes.update', $cliente) }}" class="card space-y-4 p-5"
          x-data="{ tipo: '{{ old('tipo', $cliente->tipo) }}', listas: @js(\App\Models\Cliente::LISTA_POR_TIPO), ids: @js($listas->pluck('id', 'codigo')), lista: '{{ old('lista_precio_id', $cliente->lista_precio_id) }}' }"
          x-init="if (! lista) lista = String(ids[listas[tipo]]); $watch('tipo', t => { lista = String(ids[listas[t]]); $nextTick(() => sincronizarSelect($refs.lista)) })">
        @csrf @unless ($nuevo) @method('PUT') @endunless
        @if (request('volver'))<input type="hidden" name="volver" value="{{ request('volver') }}">@endif
        <div class="grid gap-4 sm:grid-cols-4">
            <div class="sm:col-span-2"><label>Tipo de cliente *</label>
                <select name="tipo" x-model="tipo" class="input">@foreach (\App\Models\Cliente::TIPOS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
            <div class="sm:col-span-2"><label>Lista de precio</label>
                <select name="lista_precio_id" x-ref="lista" x-model="lista" class="input">@foreach ($listas as $l)<option value="{{ $l->id }}">{{ $l->nombre }} · {{ (float) $l->ajuste_pct == 0 ? 'precio base' : ($l->ajuste_pct > 0 ? '+' : '−').abs($l->ajuste_pct + 0).' %' }}</option>@endforeach</select>
                <p class="mt-1 text-xs text-espresso-600">Se asigna sola según el tipo; puede cambiarla para un cliente especial.</p></div>
            <div><label>Tipo doc.</label><select name="tipo_documento" class="input">@foreach (['CC' => 'Cédula', 'NIT' => 'NIT', 'CE' => 'Cédula extranjería', 'PAS' => 'Pasaporte'] as $k => $v)<option value="{{ $k }}" @selected(old('tipo_documento', $cliente->tipo_documento) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div><label>Documento</label><input name="documento" value="{{ old('documento', $cliente->documento) }}" class="input"></div>
            <div class="sm:col-span-2"><label>Nombre o razón social *</label><input name="nombre" value="{{ old('nombre', $cliente->nombre) }}" class="input" required></div>
            <div><label>Persona de contacto</label><input name="contacto" value="{{ old('contacto', $cliente->contacto) }}" class="input"></div>
            <div><label>Teléfono / WhatsApp</label><input name="telefono" value="{{ old('telefono', $cliente->telefono) }}" class="input"></div>
            <div class="sm:col-span-2"><label>Correo</label><input type="email" name="email" value="{{ old('email', $cliente->email) }}" class="input"></div>
            <div class="sm:col-span-3"><label>Dirección</label><input name="direccion" value="{{ old('direccion', $cliente->direccion) }}" class="input"></div>
            <div><label>Ciudad</label><input name="ciudad" value="{{ old('ciudad', $cliente->ciudad) }}" class="input"></div>
        </div>
        <div><label>Notas</label><textarea name="notas" rows="2" class="input">{{ old('notas', $cliente->notas) }}</textarea></div>
        <label class="flex items-center gap-2 font-normal"><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo', $cliente->activo ?? true))> Activo</label>
        <div class="acciones-form">@php $volver = str_starts_with((string) request('volver'), '/') && ! str_starts_with((string) request('volver'), '//') ? request('volver') : null; @endphp
            <a href="{{ $nuevo ? ($volver ?: route('clientes.index')) : route('clientes.show', $cliente) }}" class="btn-light">Cancelar</a><button class="btn-primary">Guardar</button></div>
    </form>
</x-layouts.app>
