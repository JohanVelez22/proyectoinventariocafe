@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Tarifas de mano de obra">
    <div class="mb-4 flex items-center"><p class="text-sm text-espresso-600">Catálogo que se elige al registrar la mano de obra en una orden.</p><a href="{{ route('servicios.create') }}" class="btn-primary btn-sm ml-auto">+ Servicio</a></div>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Servicio</th><th class="num">Tarifa</th><th class="num">Próximo preventivo</th></tr></thead>
            <tbody>
            @foreach ($servicios as $s)
                <tr class="{{ $s->activo ? '' : 'opacity-50' }}"><td><a href="{{ route('servicios.edit', $s) }}" class="link">{{ $s->nombre }}</a><p class="text-xs text-espresso-600">{{ $s->descripcion }}</p></td>
                    <td class="num font-semibold">{{ F::pesos($s->tarifa) }}</td><td class="num">{{ $s->dias_proximo_mantenimiento ? $s->dias_proximo_mantenimiento.' días' : '—' }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
