<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }} · Ricambio Caffè</title>
    @include('partials.tema')
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center px-4">
    <div class="card w-full max-w-md p-8 text-center">
        <p class="font-mono text-5xl font-semibold text-cobre-600">{{ $codigo }}</p>
        <h1 class="mt-3 text-xl font-semibold text-espresso-950">{{ $titulo }}</h1>
        <p class="mt-2 text-sm text-espresso-600">{{ $mensaje }}</p>
        <div class="mt-6 flex justify-center gap-2">
            <a href="javascript:history.back()" class="btn-light">Volver</a>
            <a href="{{ url('/') }}" class="btn-primary">Ir al panel</a>
        </div>
    </div>
</body>
</html>
