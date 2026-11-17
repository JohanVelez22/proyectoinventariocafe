{{-- Botón de cambio de tema: el mismo en el panel, el login y la consulta pública --}}
<button type="button" class="btn-light btn-sm w-8 px-0 {{ $clase ?? '' }}" @click="$store.tema.alternar()"
        :title="$store.tema.oscuro ? 'Modo claro' : 'Modo oscuro'"
        :aria-label="$store.tema.oscuro ? 'Cambiar a tema claro' : 'Cambiar a tema oscuro'">
    <span x-show="!$store.tema.oscuro"><x-icono n="luna" class="size-4" /></span>
    <span x-show="$store.tema.oscuro" x-cloak><x-icono n="sol" class="size-4" /></span>
</button>
