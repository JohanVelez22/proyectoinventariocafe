<x-layouts.app titulo="Usuarios">
    <div class="mb-4 flex"><a href="{{ route('usuarios.create') }}" class="btn-primary btn-sm ml-auto">+ Usuario</a></div>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th></tr></thead>
            <tbody>
            @foreach ($usuarios as $u)
                <tr><td><a href="{{ route('usuarios.edit', $u) }}" class="link">{{ $u->name }}</a></td><td>{{ $u->email }}</td><td>{{ \App\Models\User::ROLES[$u->rol] ?? $u->rol }}</td>
                    <td>{!! $u->activo ? '<span class="badge bg-emerald-100 text-emerald-800">Activo</span>' : '<span class="badge bg-red-100 text-red-700">Inactivo</span>' !!}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-espresso-600">Administrador: todo. Vendedor: ventas, clientes, inventario (sin costos) y taller. Técnico: órdenes, máquinas, clientes y consulta de inventario.</p>
</x-layouts.app>
