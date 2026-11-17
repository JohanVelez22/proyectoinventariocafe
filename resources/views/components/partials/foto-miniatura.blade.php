<figure class="group relative aspect-square overflow-hidden rounded-xl border border-crema-200 bg-crema-100">
    <button type="button" class="block size-full" @click="i = {{ $i }}; visor = true" aria-label="Ver foto">
        <img src="{{ $f->miniatura }}" alt="{{ $f->descripcion ?: $f->etapa_nombre }}" loading="lazy" class="size-full object-cover transition duration-300 group-hover:scale-105">
    </button>
    @if ($f->descripcion)<figcaption class="pointer-events-none absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/70 to-transparent px-2 pt-5 pb-1.5 text-[11px] text-white">{{ $f->descripcion }}</figcaption>@endif
    @if ($puedeEditar)
        <form method="POST" action="{{ route('fotos.destroy', $f) }}" class="absolute top-1.5 right-1.5 opacity-0 transition group-hover:opacity-100 focus-within:opacity-100"
              data-titulo="¿Eliminar la foto?" data-confirmar="La foto se borra del sistema." data-peligro>
            @csrf @method('DELETE')
            <button class="grid size-7 place-items-center rounded-lg bg-black/55 text-white backdrop-blur hover:bg-red-600" aria-label="Eliminar foto"><x-icono n="x" class="size-3.5" /></button>
        </form>
    @endif
</figure>
