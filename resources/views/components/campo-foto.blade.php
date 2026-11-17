{{--
    Foto de perfil en un formulario (usuarios y técnicos), como en control-mantenimiento:
    foto actual con "Quitar" (y deshacer), vista previa de la nueva antes de guardar y selector con estilo.
    El formulario debe llevar enctype="multipart/form-data". Envía los campos "foto" y "quitar_foto".
--}}
@props(['foto' => null, 'nombre' => '', 'etiqueta' => 'Foto'])
<div x-data="{ quitar: false, vista: null, archivo: '' }" class="sm:col-span-full">
    <label>{{ $etiqueta }}</label>
    <input type="hidden" name="quitar_foto" :value="quitar ? 1 : 0">
    <div class="campo-foto mt-1.5">
        <div class="campo-foto-marco">
            <template x-if="vista"><img :src="vista" alt="Foto nueva" class="size-full object-cover"></template>
            <template x-if="!vista">
                <div class="size-full">
                    @if ($foto)
                        <button type="button" x-show="!quitar" class="size-full" @click="$store.visor.abrir(@js($foto->url), @js($nombre))" title="Ver en grande">
                            <img src="{{ $foto->miniatura }}" alt="Foto actual" class="size-full object-cover">
                        </button>
                    @endif
                    <span x-show="{{ $foto ? 'quitar' : 'true' }}" class="grid size-full place-items-center text-espresso-600"><x-icono n="camara" class="size-7 opacity-50" /></span>
                </div>
            </template>
        </div>
        <div class="min-w-0 flex-1 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
                <label class="btn-light btn-sm m-0 cursor-pointer gap-1.5 font-semibold">
                    <x-icono n="camara" class="size-4" />
                    <span x-text="vista ? 'Cambiar imagen' : '{{ $foto ? 'Reemplazar foto' : 'Seleccionar imagen' }}'"></span>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="sr-only" x-ref="archivo"
                           @change="const f = $event.target.files[0]; if (f) { vista = URL.createObjectURL(f); archivo = f.name; quitar = false }">
                </label>
                <button type="button" x-show="vista" x-cloak class="btn-danger btn-sm" @click="vista = null; archivo = ''; $refs.archivo.value = ''"><x-icono n="x" class="size-4" /> Quitar selección</button>
                @if ($foto)
                    <button type="button" x-show="!vista && !quitar" class="btn-danger btn-sm" @click="quitar = true"><x-icono n="papelera" class="size-4" /> Quitar foto</button>
                    <button type="button" x-show="quitar" x-cloak class="btn-light btn-sm" @click="quitar = false"><x-icono n="actualizar" class="size-4" /> Deshacer</button>
                @endif
            </div>
            <p class="text-xs break-words text-pretty text-espresso-600">
                <span x-show="vista" x-cloak>Nueva imagen lista para guardar: <b x-text="archivo"></b></span>
                <span x-show="quitar && !vista" x-cloak class="font-semibold text-red-700">La foto actual se quitará al guardar.</span>
                <span x-show="!vista && !quitar">JPG, PNG o WebP · máx. 15 MB. Se ajusta y comprime sola.{{ $foto ? ' Déjelo así para conservar la actual.' : '' }}</span>
            </p>
        </div>
    </div>
</div>
