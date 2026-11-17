@php $nuevo = ! $tecnico->exists; @endphp
<x-layouts.app :titulo="$nuevo ? 'Nuevo técnico' : $tecnico->nombre">
    <form method="POST" action="{{ $nuevo ? route('tecnicos.store') : route('tecnicos.update', $tecnico) }}" enctype="multipart/form-data" class="card space-y-4 p-5">
        @csrf @unless ($nuevo) @method('PUT') @endunless
        <div class="grid gap-4 sm:grid-cols-3">
            <x-campo-foto :foto="$tecnico->exists ? $tecnico->foto_perfil : null" :nombre="$tecnico->nombre" etiqueta="Foto del técnico" />
            <div><label>Nombre *</label><input name="nombre" value="{{ old('nombre', $tecnico->nombre) }}" class="input" required></div>
            <div><label>Documento</label><input name="documento" value="{{ old('documento', $tecnico->documento) }}" class="input"></div>
            <div><label>Teléfono</label><input name="telefono" value="{{ old('telefono', $tecnico->telefono) }}" class="input"></div>
            <div><label>Especialidad</label><input name="especialidad" value="{{ old('especialidad', $tecnico->especialidad) }}" class="input" placeholder="Espresso, superautomáticas, molinos…"></div>
            <div><label>Comisión sobre mano de obra (%)</label><input type="number" step="0.5" min="0" max="100" name="comision_pct" value="{{ old('comision_pct', $tecnico->comision_pct + 0) }}" class="input" required></div>
            <div><label>Usuario del sistema</label><select name="user_id" class="input"><option value="">Sin usuario</option>@foreach ($usuarios as $u)<option value="{{ $u->id }}" @selected(old('user_id', $tecnico->user_id) == $u->id)>{{ $u->name }} · {{ $u->email }}</option>@endforeach</select>
                <p class="mt-1 text-xs text-espresso-600">Con usuario, el técnico ve sus órdenes al ingresar.</p></div>
        </div>
        <label class="flex items-center gap-2 font-normal"><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo', $tecnico->activo ?? true))> Activo</label>
        <div class="acciones-form"><a href="{{ route('tecnicos.index') }}" class="btn-light">Cancelar</a><button class="btn-primary">Guardar</button></div>
    </form>
</x-layouts.app>
