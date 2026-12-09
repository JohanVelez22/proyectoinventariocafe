import Alpine from 'alpinejs';
import TomSelect from 'tom-select';
import flatpickr from 'flatpickr';
import { Spanish } from 'flatpickr/dist/l10n/es.js';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

const pesos = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
window.pesos = (v) => pesos.format(Number(v) || 0);

/* ─── Campos de dinero con punto de mil ─────────────────────────────────────
   <input data-pesos> muestra 1.234.567,5 mientras se escribe; al enviar se convierte a 1234567.5.
   numPesos('1.234,5') → 1234.5 · miles(1234.5) → '1.234,5' */
window.numPesos = (v) => {
    if (typeof v === 'number') return v;
    const n = Number(String(v ?? '').trim().replace(/\./g, '').replace(',', '.'));
    return Number.isFinite(n) ? n : 0;
};
window.miles = (v) => {
    if (v === '' || v === null || v === undefined) return '';
    const n = typeof v === 'number' ? v : window.numPesos(v);
    return n.toLocaleString('es-CO', { maximumFractionDigits: 2 });
};
function formatearEscrito(el) {
    const antes = el.value;
    const cursor = el.selectionStart ?? antes.length;
    const digitosAntes = antes.slice(0, cursor).replace(/[^\d,]/g, '').length;
    let limpio = antes.replace(/[^\d,]/g, '');
    const partes = limpio.split(',');
    let entero = partes[0].replace(/^0+(?=\d)/, '');
    entero = entero.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const nuevo = partes.length > 1 ? `${entero},${partes.slice(1).join('').slice(0, 2)}` : entero;
    el.value = nuevo;
    // Mantener el cursor en el mismo dígito
    let pos = 0, contados = 0;
    while (pos < nuevo.length && contados < digitosAntes) { if (/[\d,]/.test(nuevo[pos])) contados++; pos++; }
    try { el.setSelectionRange(pos, pos); } catch (e) { /* algunos navegadores no lo permiten */ }
}
function iniciarPesos(raiz = document) {
    raiz.querySelectorAll('input[data-pesos]:not([data-pesos-listo])').forEach((el) => {
        el.dataset.pesosListo = '1';
        el.type = 'text';
        el.inputMode = 'decimal';
        el.autocomplete = 'off';
        el.classList.add('tabular-nums');
        // El valor que llega del servidor viene con punto decimal (3800.00): se muestra como 3.800
        if (el.value !== '' && /^-?\d+(\.\d+)?$/.test(el.value)) el.value = window.miles(Number(el.value));
    });
}
document.addEventListener('input', (e) => { if (e.target.matches?.('input[data-pesos]')) formatearEscrito(e.target); });
function normalizarPesos(form) {
    form.querySelectorAll('input[data-pesos]').forEach((el) => { if (el.value !== '') el.value = String(window.numPesos(el.value)); });
}

/* ─── Desplegables con búsqueda (TomSelect) ─────────────────────────────────
   Todo <select class="input"> se convierte, salvo los marcados con data-nativo.
   Si Alpine cambia el valor del select (x-model), se refleja en el control. */
export function iniciarSelects(raiz = document) {
    raiz.querySelectorAll('select.input:not([data-nativo]):not(.tomselected)').forEach((sel) => {
        const ts = new TomSelect(sel, {
            refreshThrottle: 0, // filtra al instante (TomSelect 2.3 espera 300 ms por defecto)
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
            // Al elegir, el control suelta el foco: la opción se ve completa de inmediato (como control-mantenimiento)
            onItemAdd() { this.wrapper.classList.remove('escribiendo'); setTimeout(() => this.blur(), 0); },
        });
        // Alpine (x-model) cambia el select original: sincronizar el control visible
        // Oculta la opción elegida en cuanto se escribe la primera letra (sin esperar el evento onType)
        ts.control_input.addEventListener('input', () => ts.wrapper.classList.toggle('escribiendo', ts.control_input.value.length > 0));
        sel.addEventListener('sincronizar', () => ts.setValue(sel.value, true));
    });
}
window.iniciarSelects = iniciarSelects;
/* Si la lista de resultados queda bajo el borde de la pantalla (tablet/celular), desplaza la página lo justo para verla completa */
window.verLista = (lista) => {
    if (!lista) return;
    requestAnimationFrame(() => {
        const abajo = lista.getBoundingClientRect().bottom - window.innerHeight;
        if (abajo > 0) window.scrollBy({ top: abajo + 12, behavior: 'smooth' });
    });
};
const reubicarDesplegables = () => document.querySelectorAll('select.tomselected').forEach((s) => s.tomselect?.isOpen && s.tomselect.positionDropdown());
window.addEventListener('resize', reubicarDesplegables);
window.addEventListener('scroll', reubicarDesplegables, true);
window.sincronizarSelect = (el) => el?.dispatchEvent(new Event('sincronizar'));

/* El calendario abre hacia abajo, centrado bajo el campo; en pantallas de hasta 640 px, centrado en la pantalla */
function centrarCalendario(fp) {
    const cal = fp.calendarContainer;
    if (!cal) return;
    requestAnimationFrame(() => {
        const r = (fp.altInput || fp.input).getBoundingClientRect();
        const ancho = cal.offsetWidth || 308;
        const vw = document.documentElement.clientWidth;
        let left = vw <= 640 ? (vw - ancho) / 2 : r.left + window.scrollX + (r.width - ancho) / 2;
        left = Math.max(8, Math.min(left, vw - ancho - 8));
        cal.style.top = `${r.bottom + window.scrollY + 6}px`;
        cal.style.left = `${Math.round(left)}px`;
        cal.style.right = 'auto';
        cal.classList.remove('arrowBottom', 'arrowRight', 'arrowLeft');
        const abajo = cal.getBoundingClientRect().bottom - window.innerHeight;
        if (abajo > 0) window.scrollBy({ top: abajo + 12, behavior: 'smooth' });
    });
}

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
            monthSelectorType: 'static', appendTo: document.body, position: 'below center',
            onReady: (_, __, fp) => { fp.altInput.className = el.className; fp.altInput.placeholder = 'dd/mm/aaaa'; },
            onOpen: (_, __, fp) => centrarCalendario(fp) });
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
    iniciarRequisitosClave();
}

/* ─── Verificador de requisitos de contraseña (igual a la regla del servidor) ───
   <input type="password" data-requisitos>  y la confirmación con  data-confirma="id-del-campo" */
const REQUISITOS_CLAVE = [
    ['Mínimo 8 caracteres', (v) => v.length >= 8],
    ['Mayúsculas y minúsculas', (v) => /\p{Ll}/u.test(v) && /\p{Lu}/u.test(v)],
    ['Al menos un número', (v) => /\d/.test(v)],
];
function iniciarRequisitosClave() {
    document.querySelectorAll('input[data-requisitos]:not([data-requisitos-listo])').forEach((el) => {
        el.dataset.requisitosListo = '1';
        const lista = document.createElement('ul');
        lista.className = 'clave-requisitos';
        lista.hidden = true;
        lista.setAttribute('aria-live', 'polite');
        lista.innerHTML = REQUISITOS_CLAVE.map(([t]) => `<li><span class="marca" aria-hidden="true">✕</span>${t}</li>`).join('');
        const ancla = el.closest('.campo-clave') || el;
        (ancla.nextElementSibling?.classList.contains('clave-mayus') ? ancla.nextElementSibling : ancla).after(lista);

        const confirma = document.querySelector(`input[data-confirma="${el.id}"]`);
        let aviso = null;
        if (confirma) {
            aviso = document.createElement('p');
            aviso.className = 'clave-coincide';
            aviso.hidden = true;
            const anclaC = confirma.closest('.campo-clave') || confirma;
            (anclaC.nextElementSibling?.classList.contains('clave-mayus') ? anclaC.nextElementSibling : anclaC).after(aviso);
        }

        const revisar = () => {
            const v = el.value;
            lista.hidden = v.length === 0;
            [...lista.children].forEach((li, i) => {
                const ok = REQUISITOS_CLAVE[i][1](v);
                li.classList.toggle('ok', ok);
                li.querySelector('.marca').textContent = ok ? '✓' : '✕';
            });
            if (aviso) {
                const c = confirma.value;
                aviso.hidden = c.length === 0;
                const igual = c === v;
                aviso.classList.toggle('ok', igual);
                aviso.textContent = igual ? '✓ Las contraseñas coinciden' : '✕ Las contraseñas no coinciden';
            }
        };
        el.addEventListener('input', revisar);
        confirma?.addEventListener('input', revisar);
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
    if (!e.defaultPrevented) normalizarPesos(f);
    // Evita doble envío: desactiva el botón y muestra "Guardando…"
    if (!e.defaultPrevented && f.method?.toLowerCase() === 'post') {
        // Token de envío único: el servidor ignora un segundo envío del mismo formulario (EnvioUnico)
        if (!f.querySelector('input[name="_idem"]')) {
            const t = document.createElement('input');
            t.type = 'hidden'; t.name = '_idem';
            t.value = crypto.randomUUID ? crypto.randomUUID() : Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
            f.appendChild(t);
        }
        f.querySelectorAll('button:not([type="button"])').forEach((b) => { b.disabled = true; b.classList.add('opacity-70'); });
    }
});

/* ─── Notificaciones tipo toast ─────────────────────────────────────────── */
/* ─── Compras: agregar un artículo (costo unitario ⇄ valor total, costo al inventario y precio sugerido) ─── */
window.articuloCompra = (regla, iva) => ({
    q: '', res: [], sel: null, abierto: false, nuevo: false,
    cantidad: 1, unitario: 0, total: 0, modo: 'unitario', iva,
    leer(texto) { return Number(String(texto).replace(/\./g, '').replace(',', '.').replace(/[^\d.]/g, '')) || 0; },
    numero(v) { return v ? Math.round(v * 100) / 100 : ''; },
    miles(v) { return window.miles(v); },
    init() {
        this.$watch('cantidad', () => this.sincronizar());
        this.$watch('unitario', () => { if (this.modo === 'unitario') this.sincronizar(); });
        this.$watch('total', () => { if (this.modo === 'total') this.sincronizar(); });
    },
    sincronizar() {
        const c = Number(this.cantidad) || 0;
        if (this.modo === 'unitario') this.total = Math.round(this.unitario * c * 100) / 100;
        else this.unitario = c > 0 ? Math.round((this.total / c) * 100) / 100 : 0;
    },
    get costoInventario() { return this.unitario * (regla.ivaComoCosto ? 1 + this.iva / 100 : 1); },
    get sugerido() {
        const costo = this.costoInventario;
        if (!costo) return 0;
        const f = costo > regla.umbral ? regla.factorAlto : regla.factor;
        return Math.ceil(Math.round(costo * f * 100) / 100 / regla.redondeo) * regla.redondeo;
    },
    async buscar() {
        if (this.q.length < 2) { this.res = []; return; }
        const r = await fetch(`/buscar/productos?q=${encodeURIComponent(this.q)}`, { headers: { Accept: 'application/json' } });
        this.res = await r.json();
        this.abierto = true;
        this.$nextTick(() => window.verLista(this.$root.querySelector('.lista-busqueda')));
    },
    elegir(p) {
        this.sel = p; this.q = p.codigo + ' · ' + p.descripcion; this.abierto = false;
        if (!this.unitario && p.ultimo_costo) { this.modo = 'unitario'; this.unitario = Math.round(p.ultimo_costo); }
    },
});

/* ─── Visor de una foto a pantalla completa (fotos de perfil de usuarios y técnicos) ─── */
Alpine.store('visor', {
    abierto: false, url: '', texto: '',
    abrir(url, texto = '') { this.url = url; this.texto = texto; this.abierto = true; },
    cerrar() { this.abierto = false; },
});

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

/* ─── Menú lateral contraíble ──────────────────────────────────────────── */
Alpine.store('barra', {
    contraida: document.documentElement.classList.contains('barra-contraida'),
    alternar() {
        this.contraida = !this.contraida;
        document.documentElement.classList.toggle('barra-contraida', this.contraida);
        try { localStorage.setItem('barra', this.contraida ? 'contraida' : 'expandida'); } catch (e) { /* almacenamiento bloqueado */ }
        setTimeout(() => window.dispatchEvent(new Event('resize')), 220); // los gráficos se reacomodan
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

/* ─── Notificaciones (campana) ─────────────────────────────────────────────
   Los avisos se calculan en el servidor; lo leído se recuerda en este navegador. */
Alpine.data('notificaciones', () => ({
    lista: [], abierto: false, leidas: [],
    init() {
        try { this.leidas = JSON.parse(localStorage.getItem('avisos-leidos') || '[]'); } catch (e) { this.leidas = []; }
        this.cargar();
        setInterval(() => this.cargar(), 60000);
    },
    async cargar() {
        try {
            const r = await fetch('/notificaciones', { headers: { Accept: 'application/json' } });
            if (r.ok) this.lista = await r.json();
        } catch (e) { /* sin conexión: se reintenta en el próximo ciclo */ }
    },
    get sinLeer() { return this.lista.filter((n) => !this.leidas.includes(n.id)).length; },
    guardar() {
        // Solo se conservan las huellas de avisos vigentes
        this.leidas = this.leidas.filter((id) => this.lista.some((n) => n.id === id));
        try { localStorage.setItem('avisos-leidos', JSON.stringify(this.leidas)); } catch (e) { /* almacenamiento bloqueado */ }
    },
    marcar(id) { if (!this.leidas.includes(id)) { this.leidas.push(id); this.guardar(); } },
    marcarTodas() { this.leidas = this.lista.map((n) => n.id); this.guardar(); },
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
        this.$nextTick(() => window.verLista(this.$root.querySelector('.lista-busqueda')));
    },
    agregar(p) {
        const ya = this.lineas.find((l) => l.producto_id === p.id);
        if (ya) { ya.cantidad++; } else {
            this.lineas.push({ producto_id: p.id, codigo: p.codigo, descripcion: p.descripcion, stock: p.stock, cantidad: 1, precio_unitario: window.miles(p.precio), precio_lista: p.precio, costo: p.costo });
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
            if (p) { l.precio_unitario = window.miles(p.precio); l.precio_lista = p.precio; }
        });
    },
    get subtotal() { return this.lineas.reduce((s, l) => s + (Number(l.cantidad) || 0) * window.numPesos(l.precio_unitario), 0); },
    get total() { return Math.max(0, this.subtotal - window.numPesos(this.descuento)); },
    get costo() { return this.lineas.reduce((s, l) => s + (Number(l.cantidad) || 0) * (Number(l.costo) || 0), 0); },
    get margen() { return this.total > 0 ? ((this.total - this.costo) / this.total) * 100 : 0; },
}));

document.addEventListener('DOMContentLoaded', () => {
    iniciarPesos();
    iniciarSelects();
    iniciarFechas();
    iniciarContrasenas();
    const avisos = window.__avisos || [];
    avisos.forEach(([t, tipo]) => Alpine.store('toasts').mostrar(t, tipo));
});

Alpine.start();
