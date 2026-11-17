<x-layouts.app titulo="Proveedores">
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_auto]">
        <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Buscar proveedor…">
        <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Buscar</button>
    </form>
    <x-encabezado :texto="\App\Support\Formato::cuenta($proveedores->total(), 'proveedor', 'proveedores')">
        <x-exportar conjunto="proveedores" />
        <a href="{{ route('proveedores.create') }}" class="btn-primary btn-sm"><x-icono n="mas" class="size-4" /> Proveedor</a>
    </x-encabezado>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Proveedor</th><th>Tipo</th><th>País</th><th>Moneda</th><th>Contacto</th><th class="num">Productos</th><th class="num">Importaciones</th></tr></thead>
            <tbody>
            @forelse ($proveedores as $p)
                <tr class="{{ $p->activo ? '' : 'opacity-50' }}">
                    <td><a href="{{ route('proveedores.edit', $p) }}" class="link">{{ $p->nombre }}</a><p class="text-xs text-espresso-600">{{ $p->documento }}</p></td>
                    <td>{{ ucfirst($p->tipo) }}</td><td>{{ $p->pais }}</td><td>{{ $p->moneda }}</td>
                    <td class="text-xs">{{ $p->email }}@if ($p->email && $p->telefono)<br>@endif<x-telefono :numero="$p->telefono" vacio="" :mensaje="'Hola, le escribimos de '.\App\Support\Telefono::empresa().'.'" /></td>
                    <td class="num">{{ $p->productos_count }}</td><td class="num">{{ $p->importaciones_count }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-espresso-600">Sin proveedores.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $proveedores->links() }}</div>
</x-layouts.app>
