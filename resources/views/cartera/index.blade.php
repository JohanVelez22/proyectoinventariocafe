@php
    use App\Support\Formato as F;
    $empresa = \App\Support\Telefono::empresa();
    $antiguedad = fn (int $d) => $d > 60 ? ['bg-red-100 text-red-800', "$d días"] : ($d > 30 ? ['bg-amber-100 text-amber-800', "$d días"] : ['bg-emerald-100 text-emerald-800', $d === 0 ? 'Hoy' : "$d días"]);
@endphp
<x-layouts.app titulo="Cartera">
    <div class="grid grid-cols-2 gap-3 sm:gap-4 {{ $admin ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }}">
        <div data-tono="cobre" class="kpi"><p class="kpi-l">Por cobrar</p><p class="kpi-v">{{ F::pesos($totales['cobrar']) }}</p><p class="kpi-s">{{ F::cuenta($porCobrar->where('exigible', '>', 0)->count(), 'cliente', 'clientes') }} con saldo</p></div>
        <div data-tono="rojo" class="kpi"><p class="kpi-l">Vencido (+30 días)</p><p class="kpi-v">{{ F::pesos($totales['vencido']) }}</p><p class="kpi-s">{{ $totales['cobrar'] > 0 ? F::num($totales['vencido'] / $totales['cobrar'] * 100).' % de lo que se debe' : 'Nada vencido' }}</p></div>
        <div data-tono="azul" class="kpi"><p class="kpi-l">En taller</p><p class="kpi-v">{{ F::pesos($totales['taller']) }}</p><p class="kpi-s">Se cobra al entregar la máquina</p></div>
        @if ($admin)<div data-tono="violeta" class="kpi"><p class="kpi-l">Por pagar a proveedores</p><p class="kpi-v">{{ F::pesos($totales['pagar']) }}</p><p class="kpi-s">{{ F::cuenta($porPagar->count(), 'proveedor', 'proveedores') }}</p></div>@endif
    </div>

    <div class="mt-6 grid gap-6 {{ $admin ? 'xl:grid-cols-[minmax(0,1fr)_26rem]' : '' }}">
        {{-- Por cobrar --}}
        <section class="card">
            <div class="card-h">
                <h2 class="card-t">Por cobrar a clientes</h2>
                <p class="text-xs text-espresso-600">Los abonos se registran en cada venta u orden.</p>
            </div>
            @forelse ($porCobrar as $c)
                @php
                    $exigibles = $c->docs->where('pendiente_entrega', false);
                    $mensaje = 'Hola '.$c->cliente->nombre.', le saludamos de '.$empresa.'. Le recordamos su saldo pendiente de '.F::pesos($c->exigible).': '
                        .$exigibles->map(fn ($d) => $d->tipo.' '.$d->numero.' ('.F::pesos($d->saldo).')')->implode(', ').'. Quedamos atentos, muchas gracias.';
                    [$tono, $texto] = $antiguedad($c->dias);
                @endphp
                <div class="border-b border-crema-200/70 last:border-0">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-5 pt-4 pb-2">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('clientes.show', $c->cliente) }}" class="link font-semibold">{{ $c->cliente->nombre }}</a>
                            <p class="text-xs text-espresso-600">{{ \App\Models\Cliente::TIPOS[$c->cliente->tipo] ?? $c->cliente->tipo }}</p>
                        </div>
                        @if ($c->exigible > 0)
                            <span class="badge {{ $tono }}" title="Antigüedad del saldo más viejo">{{ $texto }}</span>
                            <x-telefono :numero="$c->cliente->telefono" solo vacio="" :mensaje="$mensaje" />
                        @endif
                        <div class="text-right">
                            <p class="text-base font-bold tabular-nums text-espresso-900">{{ F::pesos($c->exigible > 0 ? $c->exigible : $c->saldo) }}</p>
                            <p class="text-[11px] text-espresso-600">{{ $c->exigible > 0 ? 'Saldo a cobrar' : 'Pendiente al entregar' }}</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto pb-3 sm:px-2">
                        <table class="tabla text-sm max-sm:[&_td]:px-2 max-sm:[&_th]:px-2">
                            <thead><tr><th>Documento</th><th>Fecha</th><th class="num max-sm:hidden">Total</th><th class="num max-sm:hidden">Abonado</th><th class="num">Saldo</th></tr></thead>
                            <tbody>
                            @foreach ($c->docs as $d)
                                <tr>
                                    <td><a href="{{ $d->url }}" class="link font-semibold whitespace-nowrap">{{ $d->tipo }} {{ $d->numero }}</a>
                                        @if ($d->detalle)<p class="text-xs text-espresso-600">{{ $d->detalle }}</p>@endif</td>
                                    <td class="whitespace-nowrap">{{ $d->fecha->format('d/m/Y') }}
                                        <p class="text-xs text-espresso-600">{{ $d->pendiente_entrega ? 'Aún en el taller' : ($d->dias === 0 ? 'Hoy' : "Hace $d->dias días") }}</p></td>
                                    <td class="num max-sm:hidden">{{ F::pesos($d->total) }}</td>
                                    <td class="num text-espresso-600 max-sm:hidden">{{ F::pesos($d->pagado) }}</td>
                                    <td class="num font-semibold {{ $d->pendiente_entrega ? 'text-espresso-700' : 'text-red-700' }}">{{ F::pesos($d->saldo) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <p class="px-5 py-10 text-center text-espresso-600">Nadie le debe a la empresa. 🎉</p>
            @endforelse
        </section>

        {{-- Por pagar --}}
        @if ($admin)
        <section class="card h-fit">
            <div class="card-h"><h2 class="card-t">Por pagar a proveedores</h2></div>
            @forelse ($porPagar as $p)
                @php [$tono, $texto] = $antiguedad($p->dias); @endphp
                <div class="border-b border-crema-200/70 px-5 py-4 last:border-0">
                    <div class="flex items-center gap-3">
                        <p class="min-w-0 flex-1 font-semibold leading-snug text-espresso-900">{{ $p->proveedor->nombre }}</p>
                        <span class="badge {{ $tono }}">{{ $texto }}</span>
                        <p class="font-bold tabular-nums text-espresso-900">{{ F::pesos($p->saldo) }}</p>
                    </div>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach ($p->compras as $compra)
                            <li class="flex items-center justify-between gap-3">
                                <a href="{{ route('compras.show', $compra) }}" class="link">{{ $compra->numero }}{{ $compra->factura_proveedor ? ' · '.$compra->factura_proveedor : '' }}</a>
                                <span class="text-xs text-espresso-600">{{ $compra->fecha->format('d/m/Y') }}</span>
                                <span class="tabular-nums">{{ F::pesos($compra->saldo) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="px-5 py-10 text-center text-espresso-600">No hay cuentas por pagar.</p>
            @endforelse
        </section>
        @endif
    </div>
</x-layouts.app>
