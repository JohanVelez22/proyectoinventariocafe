<x-layouts.app titulo="Clientes">
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-[1fr_auto_auto_auto]">
        <input name="q" value="{{ request('q') }}" class="input mt-0" placeholder="Nombre, documento o teléfono…">
        <select name="tipo" class="input mt-0"><option value="">Todos los tipos</option>@foreach (\App\Models\Cliente::TIPOS as $k => $v)<option value="{{ $k }}" @selected(request('tipo') === $k)>{{ $v }}</option>@endforeach</select>
        <button class="btn-dark">Filtrar</button>
        <a href="{{ route('clientes.create') }}" class="btn-primary">+ Cliente</a>
    </form>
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
                    <td>{{ $c->telefono }}</td>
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
