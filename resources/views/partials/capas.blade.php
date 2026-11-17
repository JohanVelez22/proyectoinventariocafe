{{-- Toasts --}}
<div class="no-print pointer-events-none fixed right-4 bottom-4 z-[70] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2" aria-live="polite">
    <template x-for="t in $store.toasts.lista" :key="t.id">
        <div x-transition.opacity.duration.200ms class="card pointer-events-auto flex items-start gap-3 px-4 py-3 text-sm" style="background: var(--vidrio-fuerte)">
            <span class="mt-0.5 grid size-5 shrink-0 place-items-center rounded-full text-white" :class="t.tipo === 'ok' ? 'bg-emerald-600' : 'bg-red-600'">
                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path d="M5 12l5 5L20 7"/></svg>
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
