<x-layouts.app titulo="Clientes">
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_16rem_auto]">
        <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Nombre, documento o teléfono…">
        <select name="tipo" class="input mt-0"><option value="">Todos los tipos</option>@foreach (\App\Models\Cliente::TIPOS as $k => $v)<option value="{{ $k }}" @selected(request('tipo') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn-dark"><x-icono n="buscar" class="size-4" /> Filtrar</button>
    </form>
    <x-encabezado :texto="\App\Support\Formato::cuenta($clientes->total(), 'cliente', 'clientes')">
        <x-exportar conjunto="clientes" />
        <a href="{{ route('clientes.create') }}" class="btn-primary btn-sm"><x-icono n="mas" class="size-4" /> Cliente</a>
    </x-encabezado>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Cliente</th><th>Documento</th><th>Tipo</th><th>Lista de precio</th><th>Teléfono</th><th class="num">Máquinas</th></tr></thead>
            <tbody>
            @forelse ($clientes as $c)
                <tr class="{{ $c->activo ? '' : 'opacity-50' }}">
                    <td><a href="{{ route('clientes.show', $c) }}" class="link">{{ $c->nombre }}</a><p class="text-xs text-espresso-600">{{ $c->ciudad }}</p></td>
                    <td>{{ $c->tipo_documento }} {{ $c->documento }}</td>
                    <td>{{ $c->tipo_nombre }}</td>
                    <td>{{ $c->listaPrecio->nombre }}</td>
                    <td><x-telefono :numero="$c->telefono" :mensaje="'Hola '.$c->nombre.', le saludamos de '.\App\Support\Telefono::empresa().'.'" /></td>
                    <td class="num">{{ $c->maquinas_count }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-espresso-600">No hay clientes.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $clientes->links() }}</div>
</x-layouts.app>
