{{-- Toasts --}}
<div class="no-print pointer-events-none fixed right-4 bottom-4 z-[70] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2" aria-live="polite">
    <template x-for="t in $store.toasts.lista" :key="t.id">
        <div x-transition.opacity.duration.200ms class="card pointer-events-auto flex items-start gap-3 px-4 py-3 text-sm" style="background: var(--vidrio-fuerte)">
            <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full text-white" :class="t.tipo === 'ok' ? 'bg-emerald-600' : (t.tipo === 'aviso' ? 'bg-amber-500' : 'bg-red-600')">
                <svg x-show="t.tipo === 'ok'" class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12l5 5L20 7"/></svg>
                <svg x-show="t.tipo !== 'ok'" class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M12 6v7M12 17.5v.5"/></svg>
            </span>
            <p class="flex-1 text-espresso-900" x-text="t.texto"></p>
        </div>
    </template>
</div>

{{-- Modal de confirmación --}}
<div x-data x-show="$store.confirmar.abierto" x-cloak class="no-print fixed inset-0 z-[80] grid place-items-center bg-black/40 p-4 backdrop-blur-sm"
     @keydown.escape.window="$store.confirmar.abierto=false" x-transition.opacity>
    <div class="card w-full max-w-sm p-6 text-center" style="background: var(--vidrio-fuerte)" @click.outside="$store.confirmar.abierto=false">
        <span class="mx-auto grid size-12 place-items-center rounded-2xl" :class="$store.confirmar.peligro ? 'bg-red-500/10 text-red-600' : 'bg-cobre-500/10 text-cobre-700'">
            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4M12 17h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/></svg>
        </span>
        <h3 class="mt-4 text-lg font-semibold text-espresso-950" x-text="$store.confirmar.titulo"></h3>
        <p class="mt-1.5 text-sm text-espresso-600" x-text="$store.confirmar.mensaje"></p>
        <div class="mt-6 grid grid-cols-2 gap-2">
            <button type="button" class="btn-light" @click="$store.confirmar.abierto=false">Cancelar</button>
            <button type="button" :class="$store.confirmar.peligro ? 'btn bg-red-600 text-white hover:bg-red-700' : 'btn-primary'" @click="$store.confirmar.aceptar()">Confirmar</button>
        </div>
    </div>
</div>

{{-- Visor de foto de perfil (usuarios y técnicos): mismo estilo que el de la galería --}}
<div x-data x-show="$store.visor.abierto" x-cloak x-transition.opacity class="no-print fixed inset-0 z-[90] flex items-center justify-center bg-black/85 p-4 backdrop-blur-sm"
     @click.self="$store.visor.cerrar()" @keydown.escape.window="$store.visor.cerrar()">
    <button type="button" class="absolute top-4 right-4 grid size-10 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20" @click="$store.visor.cerrar()" aria-label="Cerrar"><x-icono n="x" class="size-5" /></button>
    <figure class="flex max-h-full max-w-3xl flex-col items-center gap-3">
        <img :src="$store.visor.url" class="max-h-[80vh] rounded-2xl object-contain shadow-2xl" :alt="$store.visor.texto">
        <figcaption class="text-center text-sm font-medium text-white/85" x-text="$store.visor.texto"></figcaption>
    </figure>
</div>
