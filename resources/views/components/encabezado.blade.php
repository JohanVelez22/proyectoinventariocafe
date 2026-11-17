@props(['texto' => null])
{{-- Barra de acciones de un listado: texto a la izquierda, botones alineados a la derecha --}}
<div {{ $attributes->merge(['class' => 'mb-4 flex min-h-8 flex-wrap items-center gap-2']) }}>
    @if ($texto)<p class="text-sm text-espresso-600">{{ $texto }}</p>@endif
    <div class="ml-auto flex flex-wrap items-center gap-2">{{ $slot }}</div>
</div>
