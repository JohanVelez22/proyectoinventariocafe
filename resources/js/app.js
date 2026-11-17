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
            dropdownParent: 'body', // se abre sobre todo el documento: nunca queda debajo de otra tarjeta o tabla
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

/* ─── Contraseñas: ojo para mostrar/ocultar y aviso de Bloq Mayús (igual que control-mantenimiento) ─── */
const OJO = '<svg viewBox="0 0 24 24" fill="currentColor" class="size-5"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>';
const OJO_TACHADO = '<svg viewBox="0 0 24 24" fill="currentColor" class="size-5"><path d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78l3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z"/></svg>';

function iniciarContrasenas() {
    document.querySelectorAll('input[type="password"]:not([data-ojo])').forEach((el) => {
        el.dataset.ojo = '1';
        el.setAttribute('autocapitalize', 'none');
        el.setAttribute('spellcheck', 'false');
        const caja = document.createElement('div');
        caja.className = 'campo-clave';
        el.parentNode.insertBefore(caja, el);
        caja.appendChild(el);

        const b = document.createElement('button');
        b.type = 'button';
        b.tabIndex = -1;
        b.className = 'clave-ojo';
        b.innerHTML = OJO;
        b.setAttribute('aria-label', 'Mostrar contraseña');
        b.addEventListener('mousedown', (e) => e.preventDefault()); // no robar el foco del campo
        b.addEventListener('click', () => {
            const ver = el.type === 'password';
            el.type = ver ? 'text' : 'password';
            b.innerHTML = ver ? OJO_TACHADO : OJO;
            b.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
        caja.appendChild(b);

        const aviso = document.createElement('p');
        aviso.className = 'clave-mayus';
        aviso.setAttribute('role', 'alert');
        aviso.hidden = true;
        aviso.innerHTML = '<span aria-hidden="true">⚠️</span> Bloq Mayús está activado';
        caja.after(aviso);
        const revisar = (e) => { if (e.getModifierState) aviso.hidden = !e.getModifierState('CapsLock'); };
        el.addEventListener('keydown', revisar);
        el.addEventListener('keyup', revisar);
        el.addEventListener('blur', () => { aviso.hidden = true; });

        el.form?.addEventListener('submit', () => { el.type = 'password'; b.innerHTML = OJO; });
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
