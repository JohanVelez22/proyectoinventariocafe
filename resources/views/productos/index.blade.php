@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Inventario de repuestos">
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_auto_auto_auto]">
        <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Buscar por código, descripción o marca compatible…" autofocus>
        <select name="categoria" class="input mt-0">
            <option value="">Todas las categorías</option>
            @foreach ($categorias as $c)<option value="{{ $c->id }}" @selected(request('categoria') == $c->id)>{{ $c->nombre }}</option>@endforeach
        </select>
        <select name="estado" class="input mt-0">
            <option value="">Activos</option>
            <option value="bajo" @selected(request('estado') === 'bajo')>Stock bajo</option>
            <option value="agotado" @selected(request('estado') === 'agotado')>Agotados</option>
            <option value="inactivo" @selected(request('estado') === 'inactivo')>Inactivos</option>
        </select>
        <button class="btn-dark">Filtrar</button>
    </form>

    <div class="mb-3 flex flex-wrap items-center gap-2">
        <p class="text-sm text-espresso-600">{{ $productos->total() }} referencias</p>
        @if (auth()->user()->rol === 'admin')
            <a href="{{ route('productos.exportar') }}" class="btn-light btn-sm ml-auto">Exportar CSV</a>
            <a href="{{ route('productos.create') }}" class="btn-primary btn-sm">+ Producto</a>
        @endif
    </div>

    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr>
                <th>Código</th><th>Descripción</th><th class="num">Stock</th>
                @if (auth()->user()->rol === 'admin')<th class="num">Costo</th>@endif
                @foreach ($listas as $l)<th class="num">{{ str($l->nombre)->before(' (')->before(' /') }}</th>@endforeach
            </tr></thead>
            <tbody>
            @forelse ($productos as $p)
                <tr>
                    <td class="font-mono text-xs"><a href="{{ route('productos.show', $p) }}" class="link">{{ $p->codigo }}</a></td>
                    <td><p class="font-medium">{{ $p->descripcion }}</p><p class="text-xs text-espresso-600">{{ $p->categoria?->nombre }}{{ $p->marca_compatible ? ' · '.$p->marca_compatible : '' }}</p></td>
                    <td class="num"><span class="badge {{ $p->stock <= 0 ? 'bg-red-100 text-red-700' : ($p->stock_bajo ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-800') }}">{{ F::num($p->stock, 2) }}</span></td>
                    @if (auth()->user()->rol === 'admin')<td class="num text-espresso-600">{{ F::pesos($p->costo_promedio) }}</td>@endif
                    @foreach ($listas as $l)<td class="num {{ $loop->first ? 'font-semibold' : '' }}">{{ F::pesos($p->precioPara($l)) }}</td>@endforeach
                </tr>
            @empty
                <tr><td colspan="9" class="py-8 text-center text-espresso-600">No hay productos con ese filtro.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $productos->links() }}</div>
</x-layouts.app>
