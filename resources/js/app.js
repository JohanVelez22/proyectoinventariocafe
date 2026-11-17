import Alpine from 'alpinejs';

window.Alpine = Alpine;

const pesos = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 });
window.pesos = (v) => pesos.format(Number(v) || 0);

/**
 * Editor de líneas (venta / orden): busca productos por código o descripción y calcula totales.
 * El precio por lista lo devuelve el servidor (/api/productos?lista=ID&q=...).
 */
Alpine.data('buscadorProductos', (listaId) => ({
    q: '',
    resultados: [],
    abierto: false,
    cargando: false,
    listaId,
    async buscar() {
        if (this.q.trim().length < 2) { this.resultados = []; this.abierto = false; return; }
        this.cargando = true;
        const r = await fetch(`/buscar/productos?lista=${this.listaId}&q=${encodeURIComponent(this.q)}`, { headers: { Accept: 'application/json' } });
        this.resultados = await r.json();
        this.abierto = true;
        this.cargando = false;
    },
}));

Alpine.data('venta', (config) => ({
    clienteId: config.clienteId || '',
    listaId: config.listaId || '',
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
            if (c) { this.listaId = c.lista_precio_id; this.repreciar(); }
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

Alpine.start();
