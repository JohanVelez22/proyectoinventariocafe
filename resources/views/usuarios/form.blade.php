@php $nuevo = ! $usuario->exists; @endphp
<x-layouts.app :titulo="$nuevo ? 'Nuevo usuario' : $usuario->name">
    <form method="POST" action="{{ $nuevo ? route('usuarios.store') : route('usuarios.update', $usuario) }}" enctype="multipart/form-data" class="card max-w-2xl space-y-4 p-5">
        @csrf @unless ($nuevo) @method('PUT') @endunless
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo-foto :foto="$usuario->exists ? $usuario->foto_perfil : null" :nombre="$usuario->name" etiqueta="Foto de perfil" />
            <div><label>Nombre *</label><input name="name" value="{{ old('name', $usuario->name) }}" class="input" required></div>
            <div><label>Correo *</label><input type="email" name="email" value="{{ old('email', $usuario->email) }}" class="input" required autocomplete="off"></div>
            <div><label>Rol</label><select name="rol" class="input">@foreach (\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(old('rol', $usuario->rol) === $k)>{{ $v }}</option>@endforeach</select></div>
            <div></div>
            <div><label>{{ $nuevo ? 'Contraseña *' : 'Nueva contraseña' }}</label><input type="password" id="password" name="password" data-requisitos class="input" autocomplete="new-password" {{ $nuevo ? 'required' : '' }}>@unless ($nuevo)<p class="mt-1 text-xs text-espresso-600">Déjela vacía para no cambiarla.</p>@endunless</div>
            <div><label>Confirmar contraseña</label><input type="password" name="password_confirmation" data-confirma="password" class="input" autocomplete="new-password"></div>
        </div>
        <label class="flex items-center gap-2 font-normal"><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo', $usuario->activo))> Activo</label>
        <div class="acciones-form"><a href="{{ route('usuarios.index') }}" class="btn-light">Cancelar</a><button class="btn-primary">Guardar</button></div>
    </form>
</x-layouts.app>
