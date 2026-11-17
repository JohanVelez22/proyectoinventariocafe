@php use App\Support\Formato as F; $admin = auth()->user()->rol === 'admin'; @endphp
<x-layouts.app titulo="Inventario de repuestos">
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_15rem_12rem_auto]">
        <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Código, descripción o marca compatible…">
        <select name="categoria" class="input mt-0" data-placeholder="Categoría">
            <option value="">Todas las categorías</option>
            @foreach ($categorias as $c)<option value="{{ $c->id }}" @selected(request('categoria') == $c->id)>{{ $c->nombre }}</option>@endforeach
        </select>
        <select name="estado" class="input mt-0">
            <option value="">Activos</option>
            <option value="bajo" @selected(request('estado') === 'bajo')>Stock bajo</option>
            <option value="agotado" @selected(request('estado') === 'agotado')>Agotados</option>
            <option value="inactivo" @selected(request('estado') === 'inactivo')>Inactivos</option>
        </select>
        <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Filtrar</button>
    </form>

    <x-encabezado :texto="F::cuenta($productos->total(), 'referencia', 'referencias')">
        <x-exportar conjunto="inventario" />
        @if ($admin)<a href="{{ route('productos.create') }}" class="btn-primary btn-sm"><x-icono n="mas" class="size-4" /> Producto</a>@endif
    </x-encabezado>

    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr>
                <th>Código</th><th>Descripción</th><th class="num">Stock</th>
                @if ($admin)<th class="num">Costo</th>@endif
                @foreach ($listas as $l)<th class="num">{{ str($l->nombre)->before(' (')->before(' /') }}</th>@endforeach
            </tr></thead>
            <tbody>
            @forelse ($productos as $p)
                <tr>
                    <td class="font-mono text-xs whitespace-nowrap"><a href="{{ route('productos.show', $p) }}" class="link">{{ $p->codigo }}</a></td>
                    <td class="min-w-64"><div class="flex items-center gap-3">
                        @if ($p->foto)<img src="{{ $p->foto->miniatura }}" alt="" loading="lazy" class="size-10 shrink-0 rounded-lg border border-crema-200 object-cover">
                        @else<span class="grid size-10 shrink-0 place-items-center rounded-lg border border-crema-200 bg-crema-100 text-espresso-600/50"><x-icono n="inventario" class="size-5" /></span>@endif
                        <div class="min-w-0"><p class="font-medium">{{ $p->descripcion }}</p><p class="text-xs text-espresso-600">{{ $p->categoria?->nombre }}{{ $p->marca_compatible ? ' · '.$p->marca_compatible : '' }}</p></div>
                    </div></td>
                    <td class="num"><span class="badge {{ $p->stock <= 0 ? 'bg-red-100 text-red-700' : ($p->stock_bajo ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">{{ F::num($p->stock, 2) }}</span></td>
                    @if ($admin)<td class="num text-espresso-600">{{ F::pesos($p->costo_promedio) }}</td>@endif
                    @foreach ($listas as $l)<td class="num {{ $loop->first ? 'font-semibold' : '' }}">{{ F::pesos($p->precioPara($l)) }}</td>@endforeach
                </tr>
            @empty
                <tr><td colspan="9" class="py-10 text-center text-espresso-600">No hay productos con ese filtro.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $productos->links() }}</div>
</x-layouts.app>
