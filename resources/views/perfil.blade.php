<x-layouts.app titulo="Mi perfil">
    <form method="POST" action="{{ route('perfil.update') }}" enctype="multipart/form-data" class="card max-w-2xl space-y-5 p-5">
        @csrf @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <x-campo-foto :foto="$usuario->foto_perfil" :nombre="$usuario->name" etiqueta="Foto de perfil" />
            <div class="space-y-4">
                <div><label>Nombre *</label><input name="name" value="{{ old('name', $usuario->name) }}" class="input" required maxlength="120"></div>
                <div><label>Correo</label><p class="input flex items-center bg-crema-100/60 text-espresso-700">{{ $usuario->email }}</p></div>
                <div><label>Rol</label><p class="input flex items-center bg-crema-100/60 text-espresso-700">{{ \App\Models\User::ROLES[$usuario->rol] ?? $usuario->rol }}</p></div>
            </div>
        </div>

        <fieldset class="space-y-3 border-t border-crema-200 pt-4">
            <legend class="sr-only">Cambiar contraseña</legend>
            <p class="text-sm font-semibold text-espresso-900">Cambiar contraseña <span class="font-normal text-espresso-600">(opcional)</span></p>
            <div class="grid gap-4 sm:grid-cols-3">
                <div><label>Contraseña actual</label><input type="password" name="clave_actual" class="input" autocomplete="current-password"></div>
                <div><label>Nueva contraseña</label><input type="password" id="password" name="password" data-requisitos class="input" autocomplete="new-password"></div>
                <div><label>Confirmar nueva</label><input type="password" name="password_confirmation" data-confirma="password" class="input" autocomplete="new-password"></div>
            </div>
        </fieldset>
        <p class="text-xs text-espresso-600">El correo y el rol los cambia el administrador en Usuarios.</p>
        <div class="acciones-form"><button class="btn-primary">Guardar</button></div>
    </form>
</x-layouts.app>
