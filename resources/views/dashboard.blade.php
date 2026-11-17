@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Panel">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Ventas del mes</p><p class="kpi-v">{{ F::pesos($kpi['ventas_mes']) }}</p><p class="kpi-s">Utilidad bruta {{ F::pesos($kpi['utilidad_mes']) }}</p></div>
        <div data-tono="azul" class="kpi"><p class="kpi-l">Taller entregado (mes)</p><p class="kpi-v">{{ F::pesos($kpi['taller_mes']) }}</p><p class="kpi-s">{{ $kpi['ordenes_abiertas'] }} órdenes abiertas</p></div>
        <div data-tono="violeta" class="kpi"><p class="kpi-l">Valor del inventario</p><p class="kpi-v">{{ F::pesos($kpi['valor_inventario']) }}</p><p class="kpi-s">{{ $kpi['referencias'] }} referencias al costo</p></div>
        <a href="{{ route('productos.index', ['estado' => 'bajo']) }}" data-tono="rojo" class="kpi transition hover:border-cobre-500/60">
            <p class="kpi-l">Stock bajo</p>
            <p class="kpi-v {{ $kpi['stock_bajo'] > 0 ? 'text-red-700' : '' }}">{{ $kpi['stock_bajo'] }}</p>
            <p class="kpi-s">referencias en o bajo el mínimo</p>
        </a>
    </div>

    {{-- Gráficos: un eje por gráfico; leyenda + tooltip; colores validados para daltonismo en claro y oscuro --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        <section class="card lg:col-span-3">
            <div class="card-h"><h2 class="card-t">Ingresos de los últimos 30 días</h2></div>
            <div class="h-64 p-4"><canvas id="g-ingresos" role="img" aria-label="Ingresos diarios de mostrador y taller en los últimos 30 días"></canvas></div>
        </section>
        <section class="card lg:col-span-2">
            <div class="card-h"><h2 class="card-t">Inventario por categoría (al costo)</h2></div>
            <div class="h-64 p-4"><canvas id="g-categorias" role="img" aria-label="Valor del inventario por categoría"></canvas></div>
        </section>
    </div>
    <script type="module">
        const d = @json($graficos);
        const pesos = (v) => new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }).format(v);
        const corto = (v) => v >= 1e6 ? '$' + (v / 1e6).toLocaleString('es-CO', { maximumFractionDigits: 1 }) + ' M' : v >= 1e3 ? '$' + Math.round(v / 1e3) + ' mil' : '$' + v;
        let graficos = [];
        function pintar() {
            graficos.forEach((g) => g.destroy());
            const oscuro = document.documentElement.classList.contains('dark');
            const css = getComputedStyle(document.documentElement);
            const tinta = css.getPropertyValue('--color-espresso-600').trim();
            const rejilla = oscuro ? 'rgba(255,255,255,0.07)' : 'rgba(42,27,19,0.07)';
            const c1 = oscuro ? '#cf7a30' : '#b5651d', c2 = oscuro ? '#29a3c2' : '#0083a3';
            Chart.defaults.font.family = 'Inter, system-ui, sans-serif';
            Chart.defaults.color = tinta;
            const tooltip = { backgroundColor: oscuro ? '#2a1d15' : '#2a1b13', padding: 10, cornerRadius: 10, boxPadding: 4 };
            graficos = [
                new Chart(document.getElementById('g-ingresos'), {
                    type: 'line',
                    data: { labels: d.dias, datasets: [
                        { label: 'Mostrador', data: d.ventas, borderColor: c1, backgroundColor: c1, borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, tension: 0.3 },
                        { label: 'Taller', data: d.taller, borderColor: c2, backgroundColor: c2, borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, tension: 0.3, borderDash: [5, 4] },
                    ] },
                    options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                        plugins: { legend: { position: 'top', align: 'end', labels: { usePointStyle: true, boxWidth: 8 } },
                            tooltip: { ...tooltip, callbacks: { label: (c) => ` ${c.dataset.label}: ${pesos(c.parsed.y)}` } } },
                        scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } }, y: { beginAtZero: true, grid: { color: rejilla }, border: { display: false }, ticks: { callback: corto, maxTicksLimit: 5 } } } },
                }),
                new Chart(document.getElementById('g-categorias'), {
                    type: 'bar',
                    data: { labels: d.categorias, datasets: [{ label: 'Valor al costo', data: d.valores, backgroundColor: c1, borderRadius: 4, barThickness: 14 }] },
                    options: { indexAxis: 'y', maintainAspectRatio: false,
                        plugins: { legend: { display: false }, tooltip: { ...tooltip, callbacks: { label: (c) => ' ' + pesos(c.parsed.x) } } },
                        scales: { x: { beginAtZero: true, grid: { color: rejilla }, border: { display: false }, ticks: { callback: corto, maxTicksLimit: 4 } },
                            y: { grid: { display: false }, ticks: { callback(v) { const t = this.getLabelForValue(v); return t.length > 22 ? t.slice(0, 21) + '…' : t; } } } } },
                }),
            ];
        }
        window.addEventListener('tema-cambiado', pintar);
        pintar();
    </script>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card lg:col-span-2">
            <div class="card-h"><h2 class="card-t">Órdenes en el taller</h2><a href="{{ route('ordenes.index') }}" class="link text-sm">Ver todas</a></div>
            <div class="flex flex-wrap gap-2 border-b border-crema-100 px-5 py-3">
                @foreach (\App\Models\OrdenServicio::ESTADOS as $k => $v)
                    @if (($porEstado[$k] ?? 0) > 0)
                        <a href="{{ route('ordenes.index', ['estado' => $k]) }}"><x-estado :estado="$k" />&nbsp;<span class="text-xs font-semibold">{{ $porEstado[$k] }}</span></a>
                    @endif
                @endforeach
            </div>
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th>Orden</th><th>Cliente / máquina</th><th>Técnico</th><th>Prioridad</th><th>Estado</th><th class="num">Ingreso</th></tr></thead>
                    <tbody>
                    @forelse ($ordenes as $o)
                        <tr>
                            <td class="whitespace-nowrap"><a class="link" href="{{ route('ordenes.show', $o) }}">{{ $o->numero }}</a></td>
                            <td><p class="font-medium">{{ $o->cliente->nombre }}</p><p class="text-xs text-espresso-600">{{ $o->maquina->marca }} {{ $o->maquina->modelo }}</p></td>
                            <td><x-persona :modelo="$o->tecnico" /></td>
                            <td><x-prioridad :valor="$o->prioridad" /></td>
                            <td><x-estado :estado="$o->estado" /></td>
                            <td class="num whitespace-nowrap">{{ $o->fecha_ingreso->format('d/m/Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-espresso-600">No hay órdenes abiertas.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <div class="space-y-6">
            <section class="card">
                <div class="card-h"><h2 class="card-t">Reponer pronto</h2><a href="{{ route('productos.index', ['estado' => 'bajo']) }}" class="link text-sm">Todos</a></div>
                <ul class="divide-y divide-crema-100 text-sm">
                    @forelse ($stockBajo as $p)
                        <li class="flex items-center justify-between gap-3 px-5 py-2">
                            <a href="{{ route('productos.show', $p) }}" class="min-w-0"><p class="truncate font-medium">{{ $p->descripcion }}</p><p class="font-mono text-xs text-espresso-600">{{ $p->codigo }}</p></a>
                            <span class="badge {{ $p->stock <= 0 ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800' }}">{{ F::num($p->stock, 2) }} / {{ F::num($p->stock_minimo, 2) }}</span>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-espresso-600">Todo el inventario está sobre el mínimo.</li>
                    @endforelse
                </ul>
            </section>

            <section class="card">
                <div class="card-h"><h2 class="card-t">Preventivos próximos</h2><a href="{{ route('maquinas.index', ['preventivo' => 1]) }}" class="link text-sm whitespace-nowrap">Ver todos</a></div>
                <ul class="divide-y divide-crema-100 text-sm">
                    @forelse ($preventivos as $m)
                        <li class="flex items-center justify-between gap-3 px-5 py-2">
                            <a href="{{ route('maquinas.show', $m) }}" class="min-w-0"><p class="truncate font-medium">{{ $m->marca }} {{ $m->modelo }}</p><p class="truncate text-xs text-espresso-600">{{ $m->cliente->nombre }}</p></a>
                            <span class="badge {{ $m->proximo_mantenimiento->isPast() ? 'bg-red-100 text-red-700' : 'bg-sky-100 text-sky-800' }}">{{ $m->proximo_mantenimiento->format('d/m/Y') }}</span>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-espresso-600">Sin mantenimientos en los próximos 15 días.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-layouts.app>
