{{-- Botón "Historial": todos los eventos de este registro (solo administrador) --}}
@props(['modulo', 'id'])
@if (auth()->user()?->rol === 'admin')
    <a href="{{ route('eventos.index', ['modulo' => $modulo, 'registro' => $id]) }}" {{ $attributes->merge(['class' => 'btn-light btn-sm']) }} title="Quién creó o cambió este registro y cuándo">
        <x-icono n="eventos" class="size-4" /> Historial
    </a>
@endif
