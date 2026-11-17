<x-layouts.app titulo="Técnicos">
    <x-encabezado :texto="\App\Support\Formato::cuenta($tecnicos->count(), 'técnico', 'técnicos')"><a href="{{ route('tecnicos.create') }}" class="btn-primary btn-sm"><x-icono n="mas" class="size-4" /> Técnico</a></x-encabezado>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Técnico</th><th>Especialidad</th><th>Teléfono</th><th>Usuario</th><th class="num">Comisión M.O.</th><th class="num">Órdenes abiertas</th></tr></thead>
            <tbody>
            @forelse ($tecnicos as $t)
                <tr class="{{ $t->activo ? '' : 'opacity-50' }}">
                    <td><span class="flex items-center gap-2.5"><x-avatar :foto="$t->avatar" :nombre="$t->nombre" tam="size-9" class="text-sm" /><a href="{{ route('tecnicos.edit', $t) }}" class="link">{{ $t->nombre }}</a></span></td><td>{{ $t->especialidad }}</td><td><x-telefono :numero="$t->telefono" :mensaje="'Hola '.$t->nombre.'.'" /></td>
                    <td class="text-xs">{{ $t->user?->email ?? '—' }}</td><td class="num">{{ $t->comision_pct + 0 }} %</td>
                    <td class="num"><a href="{{ route('ordenes.index', ['tecnico' => $t->id]) }}" class="link">{{ $t->abiertas_count }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-8 text-center text-espresso-600">Sin técnicos.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
