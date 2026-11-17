@props(['titulo' => ''])
@php use App\Models\Configuracion as C; @endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white p-8 text-sm text-black">
    <div class="mx-auto max-w-3xl">
        <header class="flex items-start justify-between border-b-2 border-black pb-3">
            <div>
                <p class="text-lg font-bold">{{ C::valor('empresa_nombre') }}</p>
                <p>NIT {{ C::valor('empresa_nit') }} · {{ C::valor('empresa_direccion') }} · {{ C::valor('empresa_telefono') }}</p>
            </div>
            <p class="text-right text-lg font-bold">{{ $titulo }}</p>
        </header>
        {{ $slot }}
        <button onclick="window.print()" class="no-print btn-dark mt-8">Imprimir</button>
    </div>
</body>
</html>
