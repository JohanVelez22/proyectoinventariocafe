import Alpine from 'alpinejs';
import TomSelect from 'tom-select';
import flatpickr from 'flatpickr';
import { Spanish } from 'flatpickr/dist/l10n/es.js';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

const pesos = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
window.pesos = (v) => pesos.format(Number(v) || 0);

/* ─── Desplegables con búsqueda (TomSelect) ─────────────────────────────────
   Todo <select class="input"> se convierte, salvo los marcados con data-nativo.
   Si Alpine cambia el valor del select (x-model), se refleja en el control. */
export function iniciarSelects(raiz = document) {
    raiz.querySelectorAll('select.input:not([data-nativo]):not(.tomselected)').forEach((sel) => {
        const ts = new TomSelect(sel, {
            create: false,
            allowEmptyOption: true,
            maxOptions: 500,
            searchField: ['text'],
            placeholder: sel.dataset.placeholder || 'Buscar…',
            render: { no_results: () => '<div class="no-results">Sin resultados</div>' },
            onDropdownOpen() { this.control_input.value = ''; },
            // Mientras se escribe, se oculta la opción elegida para que el texto no se amontone
            onType(texto) { this.wrapper.classList.toggle('escribiendo', texto.length > 0); },
            onDropdownClose() { this.wrapper.classList.remove('escribiendo'); },
        });
        // Alpine (x-model) cambia el select original: sincronizar el control visible
        sel.addEventListener('sincronizar', () => ts.setValue(sel.value, true));
    });
}
window.iniciarSelects = iniciarSelects;
window.sincronizarSelect = (el) => el?.dispatchEvent(new Event('sincronizar'));

/* ─── Calendarios (Flatpickr): muestra dd/mm/aaaa, envía aaaa-mm-dd ─────── */
export function iniciarFechas(raiz = document) {
    raiz.querySelectorAll('input[type="date"]').forEach((el) => {
        el.type = 'text';
        const envoltura = document.createElement('div');
        envoltura.className = 'campo-fecha';
        el.parentNode.insertBefore(envoltura, el);
        envoltura.appendChild(el);
        envoltura.insertAdjacentHTML('beforeend', '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>');
        flatpickr(el, { locale: Spanish, dateFormat: 'Y-m-d', altInput: true, altFormat: 'd/m/Y', allowInput: true, disableMobile: true,
            onReady: (_, __, fp) => { fp.altInput.className = el.className; fp.altInput.placeholder = 'dd/mm/aaaa'; } });
    });
}

/* ─── Ojo para ver la contraseña ─────────────────────────────────────────── */
function iniciarContrasenas() {
    document.querySelectorAll('input[type="password"]:not([data-ojo])').forEach((el) => {
        el.dataset.ojo = '1';
        const caja = document.createElement('div');
        caja.className = 'relative';
        el.parentNode.insertBefore(caja, el);
        caja.appendChild(el);
        el.classList.add('pr-11');
        const b = document.createElement('button');
        b.type = 'button';
        b.tabIndex = -1;
        b.className = 'absolute right-2 bottom-[5px] inline-flex size-8 items-center justify-center rounded-lg text-espresso-600 hover:text-cobre-700';
        b.setAttribute('aria-label', 'Mostrar contraseña');
        const ojo = '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
        const tachado = '<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 5.2A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.2M6.6 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a9.8 9.8 0 0 0 5.4-1.6"/></svg>';
        b.innerHTML = ojo;
        b.addEventListener('click', () => {
            const ver = el.type === 'password';
            el.type = ver ? 'text' : 'password';
            b.innerHTML = ver ? tachado : ojo;
            b.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
        caja.appendChild(b);
        el.form?.addEventListener('submit', () => { el.type = 'password'; });
    });
}

/* ─── Confirmación con modal propio (reemplaza confirm() del navegador) ────
   <form data-confirmar="¿Seguro?" data-titulo="Anular" data-peligro> */
Alpine.store('confirmar', {
    abierto: false, titulo: '', mensaje: '', peligro: false, formulario: null,
    pedir(form) {
        this.formulario = form;
        this.titulo = form.dataset.titulo || '¿Confirmar acción?';
        this.mensaje = form.dataset.confirmar;
        this.peligro = form.hasAttribute('data-peligro');
        this.abierto = true;
    },
    aceptar() {
        this.abierto = false;
        const f = this.formulario;
        f.dataset.confirmado = '1';
        f.requestSubmit ? f.requestSubmit() : f.submit();
    },
});
document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.confirmar && !f.dataset.confirmado) {
        e.preventDefault();
        Alpine.store('confirmar').pedir(f);
        return;
    }
    // Evita doble envío: desactiva el botón y muestra "Guardando…"
    if (!e.defaultPrevented && f.method?.toLowerCase() === 'post') {
        f.querySelectorAll('button:not([type="button"])').forEach((b) => { b.disabled = true; b.classList.add('opacity-70'); });
    }
});

/* ─── Notificaciones tipo toast ─────────────────────────────────────────── */
Alpine.store('toasts', {
    lista: [],
    mostrar(texto, tipo = 'ok') {
        const id = Date.now() + Math.random();
        this.lista.push({ id, texto, tipo });
        setTimeout(() => { this.lista = this.lista.filter((t) => t.id !== id); }, 4500);
    },
});

/* ─── Tema claro / oscuro ──────────────────────────────────────────────── */
Alpine.store('tema', {
    oscuro: document.documentElement.classList.contains('dark'),
    alternar() {
        this.oscuro = !this.oscuro;
        document.documentElement.classList.toggle('dark', this.oscuro);
        try { localStorage.setItem('tema', this.oscuro ? 'oscuro' : 'claro'); } catch (e) { /* almacenamiento bloqueado */ }
        window.dispatchEvent(new Event('tema-cambiado'));
    },
});

/* ─── Buscador global (Ctrl+K) ─────────────────────────────────────────── */
Alpine.data('buscadorGlobal', () => ({
    q: '', grupos: [], abierto: false, cargando: false, indice: 0,
    get planos() { return this.grupos.flatMap((g) => g.items); },
    async buscar() {
        if (this.q.trim().length < 2) { this.grupos = []; this.abierto = false; return; }
        this.cargando = true;
        try {
            const r = await fetch(`/buscar?q=${encodeURIComponent(this.q)}`, { headers: { Accept: 'application/json' } });
            this.grupos = await r.json();
        } finally { this.cargando = false; }
        this.indice = 0;
        this.abierto = true;
    },
    mover(d) { const n = this.planos.length; if (n) this.indice = (this.indice + d + n) % n; },
    ir() { const it = this.planos[this.indice]; if (it) window.location = it.url; },
    posicion(item) { return this.planos.indexOf(item); },
}));

/* ─── Punto de venta ───────────────────────────────────────────────────── */
Alpine.data('venta', (config) => ({
    clienteId: config.clienteId || '',
    listaId: String(config.listaId || ''),
    clientes: config.clientes,
    lineas: [],
    descuento: 0,
    pagoMonto: '',
    q: '',
    resultados: [],
    abierto: false,
    init() {
        this.$watch('clienteId', (id) => {
            const c = this.clientes.find((x) => String(x.id) === String(id));
            if (c) {
                this.listaId = String(c.lista_precio_id);
                this.$nextTick(() => window.sincronizarSelect(this.$refs.lista));
                this.repreciar();
            }
        });
    },
    async buscar() {
        if (this.q.trim().length < 2) { this.resultados = []; this.abierto = false; return; }
        const r = await fetch(`/buscar/productos?lista=${this.listaId}&q=${encodeURIComponent(this.q)}`, { headers: { Accept: 'application/json' } });
        this.resultados = await r.json();
        this.abierto = true;
    },
    agregar(p) {
        const ya = this.lineas.find((l) => l.producto_id === p.id);
        if (ya) { ya.cantidad++; } else {
            this.lineas.push({ producto_id: p.id, codigo: p.codigo, descripcion: p.descripcion, stock: p.stock, cantidad: 1, precio_unitario: p.precio, precio_lista: p.precio, costo: p.costo });
        }
        this.q = ''; this.resultados = []; this.abierto = false;
        this.$nextTick(() => this.$refs.buscar?.focus());
    },
    quitar(i) { this.lineas.splice(i, 1); },
    async repreciar() {
        if (!this.lineas.length) return;
        const ids = this.lineas.map((l) => l.producto_id).join(',');
        const r = await fetch(`/buscar/productos?lista=${this.listaId}&ids=${ids}`, { headers: { Accept: 'application/json' } });
        const precios = await r.json();
        this.lineas.forEach((l) => {
            const p = precios.find((x) => x.id === l.producto_id);
            if (p) { l.precio_unitario = p.precio; l.precio_lista = p.precio; }
        });
    },
    get subtotal() { return this.lineas.reduce((s, l) => s + (Number(l.cantidad) || 0) * (Number(l.precio_unitario) || 0), 0); },
    get total() { return Math.max(0, this.subtotal - (Number(this.descuento) || 0)); },
    get costo() { return this.lineas.reduce((s, l) => s + (Number(l.cantidad) || 0) * (Number(l.costo) || 0), 0); },
    get margen() { return this.total > 0 ? ((this.total - this.costo) / this.total) * 100 : 0; },
}));

document.addEventListener('DOMContentLoaded', () => {
    iniciarSelects();
    iniciarFechas();
    iniciarContrasenas();
    const avisos = window.__avisos || [];
    avisos.forEach(([t, tipo]) => Alpine.store('toasts').mostrar(t, tipo));
});

Alpine.start();
