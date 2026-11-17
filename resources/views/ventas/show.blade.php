@php use App\Support\Formato as F; $admin = auth()->user()->rol === 'admin'; @endphp
<x-layouts.app :titulo="'Venta '.$venta->numero">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('ventas.index') }}" class="link text-sm">← Ventas</a>
        <x-estado :estado="$venta->estado" />
        <div class="acciones-encabezado ml-auto flex flex-wrap justify-end gap-2"><x-historial modulo="venta" :id="$venta->id" /><x-imprimir :url="route('ventas.imprimir', $venta)" />
            <a href="{{ route('ventas.pdf', $venta) }}" class="btn-light btn-sm"><x-icono n="pdf" class="size-4" /> PDF</a></div>
    </div>
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card self-start lg:col-span-2">
            <div class="card-h"><h2 class="card-t">Detalle</h2><span class="text-sm text-espresso-600">{{ $venta->fecha->format('d/m/Y') }} · {{ $venta->listaPrecio->nombre }}</span></div>
            <div class="overflow-x-auto">
            <table class="tabla">
                <thead><tr><th>Código</th><th>Descripción</th><th class="num">Cant.</th><th class="num">Precio</th><th class="num">Total</th>@if ($admin)<th class="num">Costo</th>@endif</tr></thead>
                <tbody>
                @foreach ($venta->items as $i)
                    <tr><td class="font-mono text-xs"><a href="{{ route('productos.show', $i->producto_id) }}" class="link">{{ $i->producto->codigo }}</a></td><td>{{ $i->descripcion }}</td>
                        <td class="num">{{ F::num($i->cantidad, 2) }}</td><td class="num">{{ F::pesos($i->precio_unitario) }}</td><td class="num font-semibold">{{ F::pesos($i->total) }}</td>
                        @if ($admin)<td class="num text-espresso-600">{{ F::pesos($i->costo_unitario * $i->cantidad) }}</td>@endif</tr>
                @endforeach
                </tbody>
                <tfoot class="text-sm">
                    <tr><td colspan="4" class="px-3 py-1 text-right">Subtotal</td><td class="num px-3">{{ F::pesos($venta->subtotal) }}</td></tr>
                    @if ($venta->descuento > 0)<tr><td colspan="4" class="px-3 py-1 text-right">Descuento</td><td class="num px-3">−{{ F::pesos($venta->descuento) }}</td></tr>@endif
                    <tr class="text-lg font-semibold"><td colspan="4" class="px-3 py-2 text-right">Total</td><td class="num px-3">{{ F::pesos($venta->total) }}</td>
                        @if ($admin)<td class="num px-3 text-xs font-normal text-emerald-700">Utilidad {{ F::pesos($venta->utilidad) }}</td>@endif</tr>
                </tfoot>
            </table>
            </div>
            @if ($venta->notas)<p class="px-5 py-3 text-sm text-espresso-600">{{ $venta->notas }}</p>@endif
            @if ($venta->estado === 'anulada')<p class="px-5 py-3 text-sm text-red-700">Anulada: {{ $venta->motivo_anulacion }}</p>@endif
        </section>

        <div class="space-y-6">
            <section class="card p-5">
                <h2 class="card-t">Cliente</h2>
                <p class="mt-2 font-semibold"><a href="{{ route('clientes.show', $venta->cliente) }}" class="link">{{ $venta->cliente->nombre }}</a></p>
                <p class="text-sm text-espresso-600">{{ $venta->cliente->tipo_documento }} {{ $venta->cliente->documento }}</p>
                <p class="text-sm"><x-telefono :numero="$venta->cliente->telefono" vacio="Sin teléfono" :mensaje="'Hola '.$venta->cliente->nombre.', le saludamos de '.\App\Support\Telefono::empresa().' sobre su compra '.$venta->numero.' por '.F::pesos($venta->total).'.'" /></p>
                <p class="mt-2 text-xs text-espresso-600">Atendió: {{ $venta->user?->name }}</p>
            </section>
            <section class="card">
                <div class="card-h"><h2 class="card-t">Pagos</h2><span class="font-semibold {{ $venta->saldo > 0 ? 'text-red-700' : 'text-emerald-700' }}">Saldo {{ F::pesos($venta->saldo) }}</span></div>
                <ul class="divide-y divide-crema-100 text-sm">
                    @forelse ($venta->pagos as $p)
                        <x-pago :pago="$p" />
                    @empty
                        <li class="px-5 py-3 text-espresso-600">Sin pagos.</li>
                    @endforelse
                </ul>
                @if ($venta->saldo > 0)
                    <form method="POST" action="{{ route('ventas.pagos.store', $venta) }}" class="grid grid-cols-2 gap-2 border-t border-crema-200 p-5">
                        @csrf
                        <input data-pesos type="text" inputmode="decimal" name="monto" value="{{ $venta->saldo }}" class="input mt-0" required>
                        <select name="metodo" class="input mt-0">@foreach (\App\Models\Pago::METODOS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                        <button class="btn-primary col-span-2">Registrar pago</button>
                    </form>
                @endif
            </section>
            @if ($admin && $venta->estado === 'activa')
                <form method="POST" action="{{ route('ventas.anular', $venta) }}" class="card space-y-2 p-5" data-titulo="¿Anular la venta?" data-confirmar="El stock vuelve al inventario y los pagos se anulan." data-peligro>
                    @csrf
                    <label>Anular venta</label>
                    <input name="motivo" class="input" placeholder="Motivo" required>
                    <button class="btn-danger w-full">Anular</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.app>
