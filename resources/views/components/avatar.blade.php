{{-- Foto de perfil redonda; al tocarla se ve en grande. Sin foto: la inicial sobre el color de la marca. --}}
@props(['foto' => null, 'nombre' => '', 'tam' => 'size-8', 'oscuro' => false])
@php $inicial = mb_strtoupper(mb_substr(trim($nombre) ?: '?', 0, 1)); @endphp
@if ($foto)
    <button type="button" {{ $attributes->merge(['class' => "avatar $tam"]) }} @click.stop="$store.visor.abrir(@js($foto->url), @js($nombre))"
            title="Ver foto de {{ $nombre }}" aria-label="Ver foto de {{ $nombre }}">
        <img src="{{ $foto->miniatura }}" alt="" class="size-full object-cover">
    </button>
@else
    <span {{ $attributes->merge(['class' => "avatar avatar-inicial $tam".($oscuro ? ' avatar-oscuro' : '')]) }} aria-hidden="true">{{ $inicial }}</span>
@endif
