<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · Ricambio Caffè</title>
    @include('partials.tema')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center px-4" style="background: radial-gradient(900px 500px at 15% 10%, rgba(192,113,47,.35), transparent 60%), radial-gradient(700px 500px at 90% 90%, rgba(115,81,61,.35), transparent 60%), #1c120d">
    <div class="w-full max-w-sm">
        <div class="mb-7 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-[#a85d22] text-white shadow-xl shadow-black/40">
                <svg viewBox="0 0 32 32" class="size-8" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 12h17v7a7 7 0 0 1-7 7h-3a7 7 0 0 1-7-7v-7Z"/><path d="M23 14h2a3 3 0 0 1 0 6h-2"/><path d="M11 4c-1 2 1 3 0 5M16 4c-1 2 1 3 0 5"/></svg>
            </span>
            <h1 class="mt-4 text-2xl font-semibold text-white">Ricambio Caffè</h1>
            <p class="text-sm text-[#dccbb2]/75">Repuestos y taller de máquinas de café</p>
        </div>
        <form method="POST" action="{{ url('/login') }}" class="card space-y-4 p-6 ring-1 ring-white/10">
            @csrf
            @error('email')<p class="rounded-xl bg-red-500/10 px-3 py-2 text-sm text-red-700">{{ $message }}</p>@enderror
            <div><label for="email">Correo</label>
                <div class="relative"><x-icono n="correo" class="pointer-events-none absolute top-[18px] left-3.5 size-[18px] text-espresso-600" />
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="input pl-11" required autofocus autocomplete="username" placeholder="usuario@empresa.com"></div></div>
            <div><label for="password">Contraseña</label>
                <div class="relative"><x-icono n="usuario" class="pointer-events-none absolute top-[18px] left-3.5 z-10 size-[18px] text-espresso-600" />
                <input id="password" name="password" type="password" class="input pl-11" required autocomplete="current-password" placeholder="••••••••"></div></div>
            <label class="flex items-center gap-2 font-normal"><input type="checkbox" name="recordar"> Recordarme</label>
            <button class="btn-primary w-full">Ingresar</button>
        </form>
        <p class="mt-5 text-center text-sm text-[#dccbb2]/75">¿Dejó su máquina en el taller? <a href="{{ route('consulta') }}" class="font-semibold text-[#e39a5c] hover:underline">Consulte su orden</a></p>
    </div>
</body>
</html>
