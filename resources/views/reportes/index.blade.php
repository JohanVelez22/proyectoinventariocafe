@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Reportes · Acumulado">
    @include('reportes._pestanas', ['conAtajos' => true])
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[11rem_11rem_12rem_auto_1fr]">
        <div><label>Desde</label><input type="date" name="desde" value="{{ $desde }}" class="input"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $hasta }}" class="input"></div>
        <div><label>Agrupar gráfico por</label><select name="agrupar" class="input"><option value="dia">Día</option><option value="mes" @selected($a['agrupar'] === 'mes')>Mes</option></select></div>
        <div class="flex items-end"><button class="btn-dark w-full"><x-icono n="buscar" class="size-4" /> Ver</button></div>
        <div class="flex items-end justify-end"><x-exportar conjunto="acumulado" :params="['desde' => $desde, 'hasta' => $hasta]" /></div>
    </form>

    {{-- Estado de resultados del periodo --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Ventas de mostrador</p><p class="kpi-v">{{ F::pesos($a['ventas']['total']) }}</p><p class="kpi-s">{{ F::cuenta($a['ventas']['n'], 'venta', 'ventas') }} · utilidad {{ F::pesos($a['ventas']['utilidad']) }}</p></div>
        <div data-tono="azul" class="kpi"><p class="kpi-l">Taller entregado</p><p class="kpi-v">{{ F::pesos($a['taller']['total']) }}</p><p class="kpi-s">{{ F::cuenta($a['taller']['n'], 'orden', 'órdenes') }} · M.O. {{ F::pesos($a['taller']['mano_obra']) }}</p></div>
        <div data-tono="verde" class="kpi"><p class="kpi-l">Utilidad bruta</p><p class="kpi-v">{{ F::pesos($a['utilidad_bruta']) }}</p><p class="kpi-s">Ventas y taller, menos el costo de lo vendido</p></div>
        <div data-tono="rojo" class="kpi"><p class="kpi-l">Gastos operativos</p><p class="kpi-v">{{ F::pesos($a['gastos']) }}</p><p class="kpi-s">Arriendo, nómina, servicios…</p></div>
        <div data-tono="{{ $a['resultado'] >= 0 ? 'verde' : 'rojo' }}" class="kpi"><p class="kpi-l">Resultado operativo</p><p class="kpi-v {{ $a['resultado'] < 0 ? 'text-red-700' : '' }}">{{ F::pesos($a['resultado']) }}</p><p class="kpi-s">Utilidad bruta − gastos</p></div>
        <div data-tono="violeta" class="kpi"><p class="kpi-l">Caja del periodo</p><p class="kpi-v">{{ F::pesos($a['caja']['ingresos'] - $a['caja']['egresos']) }}</p><p class="kpi-s">Entró {{ F::pesos($a['caja']['ingresos']) }} · salió {{ F::pesos($a['caja']['egresos']) }}</p></div>
        <div data-tono="azul" class="kpi"><p class="kpi-l">Cartera por cobrar</p><p class="kpi-v">{{ F::pesos($a['cartera']) }}</p><p class="kpi-s">Saldos de ventas y órdenes entregadas (hoy)</p></div>
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Cuentas por pagar</p><p class="kpi-v">{{ F::pesos($a['por_pagar']) }}</p><p class="kpi-s">Compras a crédito · comprado en el periodo {{ F::pesos($a['compras']) }}</p></div>
    </div>

    <section class="card mt-6">
        <div class="card-h"><h2 class="card-t">Evolución {{ $a['agrupar'] === 'mes' ? 'mensual' : 'diaria' }}</h2></div>
        <div class="h-72 p-4"><canvas id="g-serie" role="img" aria-label="Ventas, taller y egresos por periodo"></canvas></div>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        @foreach (['ingresos_concepto' => 'Ingresos de caja por concepto', 'egresos_concepto' => 'Egresos de caja por concepto'] as $clave => $titulo)
            <section class="card">
                <div class="card-h"><h2 class="card-t">{{ $titulo }}</h2></div>
                <table class="tabla"><thead><tr><th>Concepto</th><th class="num">Mov.</th><th class="num">Total</th></tr></thead><tbody>
                @forelse ($a['caja'][$clave] as $c)
                    <tr><td>{{ $c['concepto'] }}@if ($clave === 'egresos_concepto' && ! $c['gasto'])<span class="badge ml-1 bg-sky-100 text-sky-800">no es gasto</span>@endif</td><td class="num">{{ $c['n'] }}</td><td class="num font-semibold">{{ F::pesos($c['total']) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="py-4 text-center text-espresso-600">Sin movimientos en el periodo.</td></tr>
                @endforelse
                </tbody></table>
            </section>
        @endforeach
    </div>
    <script type="module">
        const s = @json($a['serie']);
        const pesos = (v) => new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(v);
        const corto = (v) => v >= 1e6 ? '$' + (v / 1e6).toLocaleString('es-CO', { maximumFractionDigits: 1 }) + ' M' : v >= 1e3 ? '$' + Math.round(v / 1e3) + ' mil' : '$' + v;
        let g;
        function pintar() {
            if (g) g.destroy();
            const oscuro = document.documentElement.classList.contains('dark');
            Chart.defaults.color = getComputedStyle(document.documentElement).getPropertyValue('--color-espresso-600').trim();
            const c = oscuro ? ['#cf7a30', '#29a3c2', '#e0a39b'] : ['#b5651d', '#0083a3', '#c0392b'];
            g = new Chart(document.getElementById('g-serie'), {
                type: 'bar',
                data: { labels: s.map((x) => x.periodo), datasets: [
                    { label: 'Ventas', data: s.map((x) => x.ventas), backgroundColor: c[0], borderRadius: 4, stack: 'v' },
                    { label: 'Taller', data: s.map((x) => x.taller), backgroundColor: c[1], borderRadius: 4, stack: 'v' },
                    { type: 'line', label: 'Egresos de caja', data: s.map((x) => x.egresos), borderColor: c[2], backgroundColor: c[2], borderWidth: 2, pointRadius: 0, tension: 0.3, borderDash: [5, 4] },
                ] },
                options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } },
                        tooltip: { backgroundColor: '#2a1b13', padding: 10, cornerRadius: 10, callbacks: { label: (x) => ' ' + x.dataset.label + ': ' + pesos(x.parsed.y) } } },
                    scales: { x: { stacked: true, grid: { display: false }, ticks: { maxTicksLimit: 12 } },
                        y: { stacked: true, beginAtZero: true, grid: { color: oscuro ? 'rgba(255,255,255,.06)' : 'rgba(42,27,19,.07)' }, border: { display: false }, ticks: { callback: corto, maxTicksLimit: 5 } } } },
            });
        }
        window.addEventListener('tema-cambiado', pintar);
        pintar();
    </script>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card">
            <div class="card-h"><h2 class="card-t">Ventas por tipo de cliente</h2></div>
            <table class="tabla"><thead><tr><th>Lista</th><th class="num">Ventas</th><th class="num">Total</th><th class="num">Utilidad</th></tr></thead><tbody>
            @forelse ($porLista as $l)<tr><td>{{ $l->nombre }}</td><td class="num">{{ $l->n }}</td><td class="num">{{ F::pesos($l->total) }}</td><td class="num">{{ F::pesos($l->utilidad) }}</td></tr>
            @empty<tr><td colspan="4" class="py-4 text-center text-espresso-600">Sin ventas en el periodo.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="card">
            <div class="card-h"><h2 class="card-t">Comisiones de técnicos</h2></div>
            <table class="tabla"><thead><tr><th>Técnico</th><th class="num">Órdenes</th><th class="num">Mano de obra</th><th class="num">Comisión</th></tr></thead><tbody>
            @forelse ($comisiones as $c)<tr><td>{{ $c->nombre }} <span class="text-xs text-espresso-600">({{ $c->comision_pct + 0 }} %)</span></td><td class="num">{{ $c->ordenes }}</td><td class="num">{{ F::pesos($c->mano_obra) }}</td><td class="num font-semibold">{{ F::pesos($c->mano_obra * $c->comision_pct / 100) }}</td></tr>
            @empty<tr><td colspan="4" class="py-4 text-center text-espresso-600">Sin órdenes entregadas en el periodo.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="card">
            <div class="card-h"><h2 class="card-t">Repuestos que más se mueven</h2></div>
            <table class="tabla"><thead><tr><th>Producto</th><th class="num">Unidades</th><th class="num">Venta</th></tr></thead><tbody>
            @forelse ($top as $t)<tr><td>@if ($p = $productos[$t->producto_id] ?? null)<a href="{{ route('productos.show', $p) }}" class="link">{{ $p->descripcion }}</a>@endif</td><td class="num">{{ F::num($t->cant, 2) }}</td><td class="num">{{ F::pesos($t->total) }}</td></tr>
            @empty<tr><td colspan="3" class="py-4 text-center text-espresso-600">Sin movimiento.</td></tr>@endforelse
            </tbody></table>
        </section>
        <section class="card">
            <div class="card-h"><h2 class="card-t">Inventario por categoría (al costo)</h2></div>
            <table class="tabla"><thead><tr><th>Categoría</th><th class="num">Refs.</th><th class="num">Unidades</th><th class="num">Valor</th></tr></thead><tbody>
            @foreach ($inventario as $i)<tr><td>{{ $i->nombre }}</td><td class="num">{{ $i->refs }}</td><td class="num">{{ F::num($i->unidades, 2) }}</td><td class="num">{{ F::pesos($i->valor) }}</td></tr>@endforeach
            </tbody></table>
        </section>
    </div>
</x-layouts.app>
