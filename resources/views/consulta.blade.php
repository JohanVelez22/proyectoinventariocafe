<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Consulta de orden · Ricambio Caffè</title>
    @include('partials.tema')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="fondo-login min-h-screen px-4 pt-20 pb-10" x-data>
    <a href="{{ route('login') }}" class="btn-light btn-sm fixed top-4 left-4 gap-1.5 pr-3 pl-2" title="Volver al ingreso"><x-icono n="flecha" class="size-4" /> Ingresar</a>
    @include('partials.boton-tema', ['clase' => 'fixed top-4 right-4'])
    <div class="mx-auto max-w-lg">
        <h1 class="text-center text-2xl font-semibold text-espresso-950">Estado de su máquina</h1>
        <p class="mt-1 text-center text-sm text-espresso-600">Escriba el código de consulta impreso en su orden de servicio.</p>
        <form method="POST" action="{{ route('consulta.buscar') }}" class="card mt-6 flex gap-2 p-4">
            @csrf
            <input name="codigo" value="{{ request('codigo') }}" class="input mt-0 font-mono uppercase tracking-widest" placeholder="ABCD2345" maxlength="12" required>
            <button class="btn-primary">Consultar</button>
        </form>

        @if (! empty($buscado))
            @if ($orden)
                <div class="card mt-6 p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm text-espresso-600">Orden {{ $orden->numero }}</p>
                            <p class="text-lg font-semibold">{{ $orden->maquina->marca }} {{ $orden->maquina->modelo }}</p>
                        </div>
                        <x-estado :estado="$orden->estado" class="text-sm" />
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                        <div><dt class="text-espresso-600">Ingreso</dt><dd class="font-medium">{{ $orden->fecha_ingreso->format('d/m/Y') }}</dd></div>
                        <div><dt class="text-espresso-600">Entrega estimada</dt><dd class="font-medium">{{ $orden->fecha_estimada?->format('d/m/Y') ?? 'Por definir' }}</dd></div>
                    </dl>
                    <h2 class="mt-5 text-sm font-semibold uppercase text-espresso-700">Avance</h2>
                    <ol class="mt-2 space-y-2 border-l-2 border-crema-300 pl-4 text-sm">
                        @foreach ($orden->eventos->where('tipo', 'estado') as $e)
                            <li><span class="font-medium">{{ \App\Models\OrdenServicio::ESTADOS[$e->estado_nuevo] ?? '' }}</span> <span class="text-espresso-600">· {{ $e->created_at->format('d/m/Y H:i') }}</span></li>
                        @endforeach
                    </ol>
                </div>
            @else
                <p class="card mt-6 p-5 text-center text-sm text-red-700">No encontramos una orden con ese código. Verifíquelo e intente de nuevo.</p>
            @endif
        @endif
        <p class="mt-8 flex flex-wrap items-center justify-center gap-x-1.5 text-center text-xs text-espresso-600">{{ \App\Models\Configuracion::valor('empresa_nombre') }} ·
            <x-telefono :numero="\App\Models\Configuracion::valor('empresa_telefono')" :mensaje="! empty($orden) ? 'Hola, consulto por mi orden '.$orden->numero.' ('.$orden->maquina->marca.' '.$orden->maquina->modelo.').' : 'Hola, quiero consultar por el servicio técnico de mi máquina.'" /></p>
    </div>
</body>
</html>
