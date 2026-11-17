@props(['titulo' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($titulo) ? $titulo.' · ' : '' }}Ricambio Caffè</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" x-data="{ menu: false }">
@php
    $u = auth()->user();
    $nav = [
        ['Panel', 'dashboard', 'dashboard', null],
        ['Ventas', 'ventas.index', 'ventas.*', 'vendedor'],
        ['Órdenes de servicio', 'ordenes.index', 'ordenes.*', 'tecnico'],
        ['Máquinas', 'maquinas.index', 'maquinas.*', 'tecnico'],
        ['Clientes', 'clientes.index', 'clientes.*', 'tecnico'],
        ['Inventario', 'productos.index', 'productos.*', null],
        ['Importaciones', 'importaciones.index', 'importaciones.*', 'admin'],
        ['Proveedores', 'proveedores.index', 'proveedores.*', 'admin'],
        ['Técnicos', 'tecnicos.index', 'tecnicos.*', 'admin'],
        ['Tarifas de servicio', 'servicios.index', 'servicios.*', 'admin'],
        ['Reportes', 'reportes', 'reportes', 'admin'],
        ['Configuración', 'configuracion', 'configuracion', 'admin'],
        ['Usuarios', 'usuarios.index', 'usuarios.*', 'admin'],
    ];
@endphp

<div class="flex min-h-screen">
    {{-- Barra lateral --}}
    <aside class="no-print fixed inset-y-0 left-0 z-40 w-64 -translate-x-full bg-espresso-950 text-crema-200 transition lg:static lg:translate-x-0"
           :class="menu && 'translate-x-0'">
        <div class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
            <svg viewBox="0 0 32 32" class="h-8 w-8 text-cobre-500" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 12h17v7a7 7 0 0 1-7 7h-3a7 7 0 0 1-7-7v-7Z"/><path d="M23 14h2a3 3 0 0 1 0 6h-2"/><path d="M11 4c-1 2 1 3 0 5M16 4c-1 2 1 3 0 5"/></svg>
            <div>
                <p class="font-semibold leading-tight text-white">Ricambio Caffè</p>
                <p class="text-xs text-crema-300/70">Inventario · Ventas · Taller</p>
            </div>
        </div>
        <nav class="space-y-0.5 p-3 text-sm">
            @foreach ($nav as [$texto, $ruta, $patron, $rol])
                @if (! $rol || $u->tieneRol($rol))
                    <a href="{{ route($ruta) }}"
                       class="block rounded-lg px-3 py-2 {{ request()->routeIs($patron) ? 'bg-cobre-600 font-semibold text-white' : 'hover:bg-white/5 hover:text-white' }}">{{ $texto }}</a>
                @endif
            @endforeach
        </nav>
    </aside>
    <div class="fixed inset-0 z-30 bg-black/40 lg:hidden" x-show="menu" x-cloak @click="menu=false"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="no-print sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-crema-200 bg-white/90 px-4 backdrop-blur lg:px-8">
            <button class="btn-light btn-sm lg:hidden" @click="menu=true" aria-label="Abrir menú">☰</button>
            <h1 class="truncate text-lg font-semibold text-espresso-950">{{ $titulo ?? '' }}</h1>
            <div class="ml-auto flex items-center gap-2">
                @if ($u->tieneRol('vendedor'))
                    <a href="{{ route('ventas.create') }}" class="btn-primary btn-sm hidden sm:inline-flex">+ Venta</a>
                @endif
                <a href="{{ route('ordenes.create') }}" class="btn-dark btn-sm hidden sm:inline-flex">+ Orden</a>
                <div class="hidden text-right text-xs sm:block">
                    <p class="font-semibold">{{ $u->name }}</p>
                    <p class="text-espresso-600">{{ \App\Models\User::ROLES[$u->rol] ?? $u->rol }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-light btn-sm">Salir</button></form>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 lg:px-8">
            @if (session('ok'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('ok') }}</div>
            @endif
            @if ($errors->any())
                <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
