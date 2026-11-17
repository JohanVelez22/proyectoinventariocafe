@props(['titulo' => null])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $titulo ? $titulo.' · ' : '' }}Ricambio Caffè</title>
    @include('partials.tema')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ menu: false }" @keydown.window.ctrl.k.prevent="$refs.buscador?.focus()">
@php
    $u = auth()->user();
    $nav = [
        'Operación' => [
            ['Panel', 'dashboard', 'dashboard', null, 'panel'],
            ['Ventas', 'ventas.index', 'ventas.*', 'vendedor', 'venta'],
            ['Caja', 'caja.index', 'caja.*', 'vendedor', 'caja'],
            ['Cartera', 'cartera', 'cartera', 'vendedor', 'lista'],
            ['Órdenes de servicio', 'ordenes.index', 'ordenes.*', 'tecnico', 'orden'],
            ['Máquinas', 'maquinas.index', 'maquinas.*', 'tecnico', 'maquina'],
            ['Clientes', 'clientes.index', 'clientes.*', 'tecnico', 'cliente'],
        ],
        'Inventario' => [
            ['Repuestos', 'productos.index', 'productos.*', null, 'inventario'],
            ['Compras', 'compras.index', 'compras.*', 'admin', 'compra'],
            ['Importaciones', 'importaciones.index', 'importaciones.*', 'admin', 'importacion'],
            ['Proveedores', 'proveedores.index', 'proveedores.*', 'admin', 'proveedor'],
        ],
        'Administración' => [
            ['Técnicos', 'tecnicos.index', 'tecnicos.*', 'admin', 'tecnico'],
            ['Tarifas de servicio', 'servicios.index', 'servicios.*', 'admin', 'tarifa'],
            ['Reportes', 'reportes.diario', 'reportes*', 'admin', 'reporte'],
            ['Eventos', 'eventos.index', 'eventos.*', 'admin', 'eventos'],
            ['Respaldos', 'respaldos.index', 'respaldos.*', 'admin', 'respaldo'],
            ['Configuración', 'configuracion', 'configuracion', 'admin', 'config'],
            ['Usuarios', 'usuarios.index', 'usuarios.*', 'admin', 'usuario'],
            ['Sistema', 'sistema', 'sistema', 'admin', 'actualizar'],
        ],
    ];
@endphp

<div class="flex min-h-screen">
    {{-- Barra lateral --}}
    <aside class="barra-lateral no-print fixed inset-y-0 left-0 z-[60] flex w-64 -translate-x-full flex-col bg-barra/95 text-[#eadfce] backdrop-blur-xl transition-[transform,width] duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
           :class="menu && 'translate-x-0 abierta'">
        <div class="flex h-16 shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <span class="grid size-9 place-items-center rounded-xl bg-[#a85d22] text-white shadow-lg shadow-black/30">
                <svg viewBox="0 0 32 32" class="size-6" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 12h17v7a7 7 0 0 1-7 7h-3a7 7 0 0 1-7-7v-7Z"/><path d="M23 14h2a3 3 0 0 1 0 6h-2"/><path d="M11 4c-1 2 1 3 0 5M16 4c-1 2 1 3 0 5"/></svg>
            </span>
            <div class="solo-expandida leading-tight">
                <p class="font-semibold text-white">Ricambio Caffè</p>
                <p class="text-[11px] text-[#dccbb2]/70">Inventario · Ventas · Taller</p>
            </div>
        </div>
        {{-- Contraer / expandir el menú (escritorio) --}}
        <button type="button" class="boton-contraer absolute top-[1.15rem] -right-3 z-10 hidden size-6 place-items-center rounded-full border border-white/15 bg-[#2a1d15] text-[#eadfce] shadow-md hover:bg-[#a85d22] lg:grid"
                @click="$store.barra.alternar()" :title="$store.barra.contraida ? 'Expandir menú' : 'Contraer menú'" aria-label="Contraer o expandir el menú">
            <x-icono n="contraer" class="size-3.5 transition-transform" />
        </button>
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4 text-sm">
            @foreach ($nav as $grupo => $items)
                @php $visibles = array_filter($items, fn ($i) => ! $i[3] || $u->tieneRol($i[3])); @endphp
                @if ($visibles)
                    <div>
                        <p class="solo-expandida mb-1.5 px-3 text-[10px] font-semibold tracking-[0.14em] text-[#dccbb2]/45 uppercase">{{ $grupo }}</p>
                        @foreach ($visibles as [$texto, $ruta, $patron, $rol, $icono])
                            <a href="{{ route($ruta) }}" title="{{ $texto }}"
                               class="enlace-menu flex h-10 items-center gap-3 rounded-xl px-3 transition {{ request()->routeIs($patron) ? 'bg-[#a85d22] font-semibold text-white shadow-md shadow-black/25' : 'text-[#eadfce]/80 hover:bg-white/[0.06] hover:text-white' }}">
                                <x-icono :n="$icono" class="size-[18px]" /> <span class="solo-expandida truncate">{{ $texto }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
        <div class="shrink-0 border-t border-white/10 p-3">
            <div class="flex items-center gap-1 rounded-xl">
                <a href="{{ route('perfil') }}" title="Mi perfil: foto, nombre y contraseña"
                   class="flex min-w-0 flex-1 items-center gap-3 rounded-xl px-2 py-2 transition {{ request()->routeIs('perfil') ? 'bg-white/10' : 'hover:bg-white/[0.06]' }}">
                    <x-avatar :foto="$u->foto_perfil" :nombre="$u->name" tam="size-9" oscuro class="text-sm" />
                    <span class="solo-expandida min-w-0 flex-1 leading-tight">
                        <span class="block truncate text-sm font-medium text-white">{{ $u->name }}</span>
                        <span class="block text-[11px] text-[#dccbb2]/60">{{ \App\Models\User::ROLES[$u->rol] ?? $u->rol }} · Mi perfil</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}" class="solo-expandida">@csrf
                    <button class="inline-flex size-8 items-center justify-center rounded-lg text-[#eadfce]/70 hover:bg-white/10 hover:text-white" title="Cerrar sesión" aria-label="Cerrar sesión"><x-icono n="salir" class="size-[18px]" /></button>
                </form>
            </div>
        </div>
    </aside>
    <div class="fixed inset-0 z-[55] bg-black/40 backdrop-blur-sm lg:hidden" x-show="menu" x-cloak x-transition.opacity @click="menu=false"></div>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="barra-superior no-print sticky top-0 z-20 grid min-h-16 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2 border-b border-crema-200/70 px-4 py-3 backdrop-blur-xl lg:grid-cols-[minmax(0,1fr)_minmax(0,32rem)_minmax(0,1fr)] lg:py-0 lg:px-8">
            <div class="flex min-w-0 items-center gap-3">
                <button class="btn-light btn-sm w-8 shrink-0 px-0 lg:hidden" @click="menu=true" aria-label="Abrir menú"><x-icono n="menu" class="size-4" /></button>
                <h1 class="min-w-0 truncate text-lg font-semibold text-espresso-950">{{ $titulo ?? '' }}</h1>
            </div>

            {{-- Buscador global, centrado --}}
            <div class="relative order-last col-span-2 w-full lg:order-none lg:col-span-1" x-data="buscadorGlobal" @click.outside="abierto=false">
                <x-icono n="buscar" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-espresso-600" />
                <input x-ref="buscador" x-model="q" @input.debounce.250ms="buscar()" @focus="q.length > 1 && (abierto = true)"
                       @keydown.down.prevent="mover(1)" @keydown.up.prevent="mover(-1)" @keydown.enter.prevent="ir()" @keydown.escape="abierto=false; $el.blur()"
                       class="input mt-0 h-10 pr-16 pl-10" placeholder="{{ $u->rol === 'admin' ? 'Buscar repuesto, cliente, orden, usuario…' : 'Buscar repuesto, cliente, orden, serie…' }}" autocomplete="off" aria-label="Buscador global">
                <kbd class="pointer-events-none absolute top-1/2 right-3 hidden -translate-y-1/2 rounded-md border border-crema-300 px-1.5 text-[10px] font-semibold text-espresso-600 lg:block">Ctrl K</kbd>
                <div x-show="abierto" x-cloak x-transition.opacity.duration.150ms class="menu-flotante top-12 right-0 left-0 max-h-[70vh] overflow-y-auto p-2">
                    <template x-for="g in grupos" :key="g.grupo">
                        <div class="mb-1">
                            <p class="px-3 pt-2 pb-1 text-[10px] font-semibold tracking-wider text-espresso-600 uppercase" x-text="g.grupo"></p>
                            <template x-for="it in g.items" :key="it.url">
                                <a :href="it.url" class="menu-item" :class="posicion(it) === indice && 'bg-cobre-500/10 text-cobre-700'" @mouseenter="indice = posicion(it)">
                                    <span class="min-w-0 flex-1"><span class="block truncate font-medium" x-text="it.titulo"></span><span class="block truncate text-xs text-espresso-600" x-text="it.detalle"></span></span>
                                    <span class="text-xs font-semibold whitespace-nowrap text-espresso-600" x-text="it.extra"></span>
                                </a>
                            </template>
                        </div>
                    </template>
                    <p x-show="!cargando && !grupos.length" class="px-3 py-4 text-center text-sm text-espresso-600">Sin resultados para "<span x-text="q"></span>"</p>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2">
                {{-- Notificaciones --}}
                <div class="relative" x-data="notificaciones" @click.outside="abierto=false" @keydown.escape="abierto=false">
                    <button type="button" class="btn-light btn-sm relative w-8 px-0" @click="abierto=!abierto" :aria-expanded="abierto" aria-label="Notificaciones">
                        <x-icono n="campana" class="size-4" />
                        <span x-show="sinLeer" x-cloak class="absolute -top-1.5 -right-1.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white ring-2 ring-crema-50" x-text="sinLeer > 9 ? '9+' : sinLeer"></span>
                    </button>
                    <div x-show="abierto" x-cloak x-transition.opacity.duration.150ms class="menu-flotante top-10 right-0 w-[min(22rem,calc(100vw-2rem))] p-0">
                        <div class="flex items-center justify-between border-b border-crema-200 px-4 py-3">
                            <p class="text-sm font-semibold text-espresso-950">Notificaciones</p>
                            <button type="button" class="text-xs font-medium text-cobre-700 hover:underline" x-show="sinLeer" @click="marcarTodas()">Marcar todo como leído</button>
                        </div>
                        <div class="max-h-[60vh] overflow-y-auto p-1.5">
                            <template x-for="n in lista" :key="n.id">
                                <a :href="n.url" @click="marcar(n.id)" class="flex gap-3 rounded-xl px-3 py-2.5 hover:bg-cobre-500/10" :class="!leidas.includes(n.id) && 'bg-cobre-500/[0.06]'">
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="{ 'bg-red-500': n.nivel === 'alerta', 'bg-amber-500': n.nivel === 'aviso', 'bg-sky-500': n.nivel === 'info' }"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-sm text-espresso-950" :class="!leidas.includes(n.id) && 'font-semibold'" x-text="n.titulo"></span>
                                        <span class="block text-xs text-espresso-600" x-text="n.detalle"></span>
                                    </span>
                                </a>
                            </template>
                            <div x-show="!lista.length" class="flex flex-col items-center gap-2 px-4 py-8 text-center text-sm text-espresso-600">
                                <x-icono n="campana" class="size-7 opacity-40" /> Todo al día. No hay avisos pendientes.
                            </div>
                        </div>
                    </div>
                </div>
                @include('partials.boton-tema')
                @if ($u->tieneRol('vendedor'))
                    <a href="{{ route('ventas.create') }}" class="btn-primary btn-sm hidden xl:inline-flex"><x-icono n="mas" class="size-4" /> Venta</a>
                @endif
                <a href="{{ route('ordenes.create') }}" class="btn-dark btn-sm hidden xl:inline-flex"><x-icono n="mas" class="size-4" /> Orden</a>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 lg:px-8">
            @if (config('ricambio.demo'))
                <div class="aviso-demo mb-5 flex items-center gap-2 rounded-xl px-4 py-2 text-sm" role="note">
                    <x-icono n="info" class="size-4" /> <span><b>Versión de demostración.</b> Pruebe con libertad: los datos son ficticios y se reinician cada noche.</span>
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-5 flex gap-3 rounded-xl border border-red-200 bg-red-50/90 px-4 py-3 text-sm text-red-800 backdrop-blur" role="alert">
                    <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 8v4M12 16h.01"/></svg>
                    <ul class="space-y-0.5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>

@include('partials.capas')
@php $avisos = []; if (session('ok')) { $avisos[] = [session('ok'), 'ok']; } if (session('aviso')) { $avisos[] = [session('aviso'), 'aviso']; } @endphp
<script>window.__avisos = {{ Js::from($avisos) }};</script>
</body>
</html>
