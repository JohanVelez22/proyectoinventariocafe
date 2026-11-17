{{--
    Teléfono con llamada y WhatsApp (como en control-mantenimiento).
    <x-telefono :numero="$cliente->telefono" :mensaje="'Hola …'" />
    El número abre la llamada (en el celular); el botón verde abre el chat de WhatsApp con el mensaje ya escrito.
--}}
@props(['numero' => null, 'mensaje' => null, 'vacio' => '—', 'solo' => false])
@php
    use App\Support\Telefono;
    $wa = Telefono::enlaceWhatsapp($numero, $mensaje);
    $tel = Telefono::enlaceLlamada($numero);
@endphp
@if (blank($numero))
    <span class="text-espresso-600">{{ $vacio }}</span>
@else
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap']) }}>
        @unless ($solo)
            @if ($tel)<a href="{{ $tel }}" class="hover:underline" title="Llamar">{{ $numero }}</a>@else<span>{{ $numero }}</span>@endif
        @endunless
        @if ($wa)
            <a href="{{ $wa }}" target="_blank" rel="noopener noreferrer" class="boton-wa" title="Escribir por WhatsApp a {{ $numero }}" aria-label="Escribir por WhatsApp a {{ $numero }}">
                <svg viewBox="0 0 24 24" class="size-3.5" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.79-1.47-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.22 1.36.19 1.87.12.57-.08 1.75-.72 2-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.32l-.34-.2-3.57.94.95-3.48-.22-.36a9.4 9.4 0 0 1-1.44-5.02c0-5.2 4.23-9.44 9.44-9.44a9.38 9.38 0 0 1 6.67 2.77 9.38 9.38 0 0 1 2.76 6.68c0 5.2-4.24 9.43-9.44 9.43m8.03-17.46A11.26 11.26 0 0 0 12.05.72C5.8.72.7 5.8.7 12.07c0 2 .52 3.95 1.52 5.67L.6 23.6l6-1.57a11.3 11.3 0 0 0 5.43 1.38h.01c6.25 0 11.34-5.09 11.35-11.35 0-3.03-1.18-5.88-3.32-8.02"/></svg>
            </a>
        @endif
    </span>
@endif
