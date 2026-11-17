<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · Ricambio Caffè</title>
    @include('partials.tema')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="fondo-login grid min-h-screen place-items-center px-4 py-10" x-data>
    {{-- Cambio de tema --}}
    @include('partials.boton-tema', ['clase' => 'fixed top-4 right-4'])

    <div class="w-full max-w-sm">
        <div class="mb-7 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-[#a85d22] text-white shadow-xl shadow-black/25">
                <svg viewBox="0 0 32 32" class="size-8" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 12h17v7a7 7 0 0 1-7 7h-3a7 7 0 0 1-7-7v-7Z"/><path d="M23 14h2a3 3 0 0 1 0 6h-2"/><path d="M11 4c-1 2 1 3 0 5M16 4c-1 2 1 3 0 5"/></svg>
            </span>
            <h1 class="mt-4 text-2xl font-semibold text-espresso-950">Ricambio Caffè</h1>
            <p class="text-sm text-espresso-600">Repuestos y taller de máquinas de café</p>
        </div>
        <form method="POST" action="{{ url('/login') }}" class="card space-y-4 p-6">
            @csrf
            @error('email')<p class="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-700">{{ $message }}</p>@enderror
            <div>
                <label for="email" class="flex items-center gap-1.5"><x-icono n="correo" class="size-4 text-cobre-600" /> Correo</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="input" required autofocus autocomplete="username" placeholder="usuario@empresa.com">
            </div>
            <div>
                <label for="password" class="flex items-center gap-1.5"><x-icono n="usuario" class="size-4 text-cobre-600" /> Contraseña</label>
                <input id="password" name="password" type="password" class="input" required autocomplete="current-password" placeholder="••••••••">
            </div>
            <label class="flex items-center gap-2 font-normal"><input type="checkbox" name="recordar"> Recordarme</label>
            <button class="btn-primary w-full">Ingresar</button>
        </form>
        @if (config('ricambio.demo'))
            <div class="card mt-4 p-4">
                <p class="text-sm font-semibold text-espresso-900">Cuentas de demostración</p>
                <p class="mb-3 text-xs text-espresso-600">Toque una para llenar el formulario. Cada rol ve opciones distintas.</p>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (config('ricambio.demo_cuentas') as [$rol, $correo, $clave])
                        <button type="button" class="btn-light btn-sm" @click="document.getElementById('email').value = @js($correo); document.getElementById('password').value = @js($clave); document.getElementById('password').focus()">{{ $rol }}</button>
                    @endforeach
                </div>
            </div>
        @endif
        <p class="mt-5 text-center text-sm text-espresso-600">¿Dejó su máquina en el taller? <a href="{{ route('consulta') }}" class="link">Consulte su orden</a></p>
    </div>
</body>
</html>
