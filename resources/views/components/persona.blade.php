{{-- Avatar + nombre de un técnico o usuario (o "—" si no hay). --}}
@props(['modelo' => null, 'tam' => 'size-7'])
@if ($modelo)
    @php
        $nombre = $modelo->nombre ?? $modelo->name;
        $foto = $modelo instanceof \App\Models\Tecnico ? $modelo->avatar : $modelo->foto_perfil;
    @endphp
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
        <x-avatar :foto="$foto" :nombre="$nombre" :tam="$tam" class="text-xs" />
        <span class="truncate">{{ $nombre }}</span>
    </span>
@else
    <span class="text-espresso-600">—</span>
@endif
