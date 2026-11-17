@props(['modelo', 'tipo', 'etapas' => false, 'puedeEditar' => true, 'titulo' => 'Fotos'])
{{--
    Galería con visor ampliado y carga múltiple (también desde la cámara del celular).
    Con etapas=true agrupa en Antes / Durante / Después para comparar el estado de la máquina.
--}}
@php
    $fotos = $modelo->fotos;
    $lista = $fotos->values()->map(fn ($f) => ['url' => $f->url, 'texto' => trim($f->etapa_nombre.($f->descripcion ? ' · '.$f->descripcion : '').' · '.$f->created_at->format('d/m/Y H:i'))]);
@endphp
<section {{ $attributes->merge(['class' => 'card']) }} x-data="{ visor: false, i: 0, fotos: @js($lista), subir: false }" @keydown.escape.window="visor=false"
         @keydown.arrow-right.window="visor && (i = (i + 1) % fotos.length)" @keydown.arrow-left.window="visor && (i = (i - 1 + fotos.length) % fotos.length)">
    <div class="card-h">
        <h2 class="card-t">{{ $titulo }} <span class="ml-1 font-normal text-espresso-600 normal-case">({{ $fotos->count() }})</span></h2>
        @if ($puedeEditar)
            <button type="button" class="btn-light btn-sm" @click="subir = !subir"><x-icono n="camara" class="size-4" /> Agregar fotos</button>
        @endif
    </div>

    @if ($puedeEditar)
        <form x-show="subir" x-cloak x-transition method="POST" action="{{ route('fotos.store', [$tipo, $modelo->id]) }}" enctype="multipart/form-data"
              class="grid gap-3 border-b border-crema-200 p-4 sm:grid-cols-[1fr_auto]" x-data="{ n: 0 }">
            @csrf
            <label class="flex min-h-[42px] cursor-pointer items-center gap-3 rounded-xl border border-dashed border-crema-300 px-4 py-2 font-normal hover:border-cobre-500/60">
                <x-icono n="camara" class="size-5 text-cobre-600" />
                <span class="text-sm" x-text="n ? n + (n === 1 ? ' foto lista' : ' fotos listas') : 'Elegir fotos o tomar con la cámara (máx. 12, 15 MB c/u)'"></span>
                <input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple required class="sr-only" @change="n = $event.target.files.length">
            </label>
            <div class="grid gap-3 sm:col-span-2 sm:grid-cols-[12rem_1fr_auto]">
                @if ($etapas)
                    <select name="etapa" class="input mt-0">
                        @foreach (\App\Models\Foto::ETAPAS as $k => $v)@if ($k !== 'general')<option value="{{ $k }}">{{ $v }}</option>@endif @endforeach
                    </select>
                @endif
                <input name="descripcion" class="input mt-0 {{ $etapas ? '' : 'sm:col-span-2' }}" maxlength="255" placeholder="Descripción (opcional): grupo 2, caldera abierta…">
                <button class="btn-primary" :disabled="!n">Subir</button>
            </div>
        </form>
    @endif

    @php $indice = fn ($f) => $fotos->values()->search(fn ($x) => $x->id === $f->id); @endphp
    @if ($etapas)
        {{-- Comparación lado a lado: cómo llegó, durante el trabajo y cómo se entregó --}}
        <div class="grid grid-cols-3 gap-2 p-3 sm:gap-4 sm:p-4">
            @foreach (['antes', 'durante', 'despues'] as $etapa)
                @php $grupo = $fotos->where('etapa', $etapa); @endphp
                <div class="min-w-0">
                    <p class="kpi-l mb-2 flex items-center justify-between gap-1 truncate">{{ \App\Models\Foto::ETAPAS[$etapa] }} <span class="font-normal normal-case">{{ $grupo->count() }}</span></p>
                    @if ($grupo->isEmpty())
                        <div class="grid aspect-square place-items-center rounded-xl border border-dashed lg:aspect-[2/1] border-crema-300 text-xs text-espresso-600">Sin fotos</div>
                    @else
                        <div class="grid grid-cols-1 gap-2 lg:grid-cols-2">
                            @foreach ($grupo as $f)
                                @include('components.partials.foto-miniatura', ['f' => $f, 'i' => $indice($f)])
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @elseif ($fotos->isEmpty())
        <div class="flex flex-col items-center gap-2 px-5 py-8 text-center text-sm text-espresso-600">
            <x-icono n="camara" class="size-8 opacity-40" />
            <p>Aún no hay fotos.</p>
        </div>
    @else
        <div class="grid grid-cols-3 gap-2 p-4 sm:grid-cols-4 lg:grid-cols-6">
            @foreach ($fotos as $f)
                @include('components.partials.foto-miniatura', ['f' => $f, 'i' => $indice($f)])
            @endforeach
        </div>
    @endif

    {{-- Visor a pantalla completa (se monta en <body>: dentro de una tarjeta con desenfoque "fixed" no cubriría la ventana) --}}
    <template x-teleport="body">
    <div x-show="visor" x-cloak x-transition.opacity class="fixed inset-0 z-[90] flex items-center justify-center bg-black/85 p-4 backdrop-blur-sm" @click.self="visor=false">
        <button type="button" class="absolute top-4 right-4 grid size-10 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" @click="visor=false" aria-label="Cerrar"><x-icono n="x" class="size-5" /></button>
        <button type="button" x-show="fotos.length > 1" class="absolute left-3 grid size-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" @click="i = (i - 1 + fotos.length) % fotos.length" aria-label="Anterior"><x-icono n="flecha" class="size-5" /></button>
        <figure class="flex max-h-full max-w-5xl flex-col items-center gap-3">
            <img :src="fotos[i]?.url" class="max-h-[80vh] rounded-xl object-contain shadow-2xl" alt="">
            <figcaption class="text-center text-sm text-white/85"><span x-text="fotos[i]?.texto"></span> · <span x-text="(i + 1) + ' de ' + fotos.length"></span></figcaption>
        </figure>
        <button type="button" x-show="fotos.length > 1" class="absolute right-3 grid size-11 rotate-180 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" @click="i = (i + 1) % fotos.length" aria-label="Siguiente"><x-icono n="flecha" class="size-5" /></button>
    </div>
    </template>
</section>
