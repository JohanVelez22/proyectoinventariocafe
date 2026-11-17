<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ingresar · Ricambio Caffè</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-espresso-950 px-4">
    <div class="w-full max-w-sm">
        <div class="mb-6 text-center text-crema-100">
            <svg viewBox="0 0 32 32" class="mx-auto h-12 w-12 text-cobre-500" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 12h17v7a7 7 0 0 1-7 7h-3a7 7 0 0 1-7-7v-7Z"/><path d="M23 14h2a3 3 0 0 1 0 6h-2"/><path d="M11 4c-1 2 1 3 0 5M16 4c-1 2 1 3 0 5"/></svg>
            <h1 class="mt-3 text-2xl font-semibold">Ricambio Caffè</h1>
            <p class="text-sm text-crema-300/70">Repuestos y taller de máquinas de café</p>
        </div>
        <form method="POST" action="{{ url('/login') }}" class="card space-y-4 p-6">
            @csrf
            @error('email')<p class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>@enderror
            <div><label for="email">Correo</label><input id="email" name="email" type="email" value="{{ old('email') }}" class="input" required autofocus autocomplete="username"></div>
            <div><label for="password">Contraseña</label><input id="password" name="password" type="password" class="input" required autocomplete="current-password"></div>
            <label class="flex items-center gap-2 font-normal"><input type="checkbox" name="recordar" class="rounded border-crema-300 text-cobre-600"> Recordarme</label>
            <button class="btn-primary w-full">Ingresar</button>
        </form>
        <p class="mt-4 text-center text-sm text-crema-300/70">¿Dejó su máquina en el taller? <a href="{{ route('consulta') }}" class="font-semibold text-cobre-500 hover:underline">Consulte su orden</a></p>
    </div>
</body>
</html>
