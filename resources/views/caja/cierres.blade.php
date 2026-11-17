@php use App\Support\Formato as F; @endphp
<x-layouts.app titulo="Historial de cierres de caja">
    <x-encabezado :texto="F::cuenta($cierres->total(), 'cierre', 'cierres')">
        <a href="{{ route('caja.index') }}" class="btn-light btn-sm">Caja</a>
        <a href="{{ route('caja.cierre') }}" class="btn-primary btn-sm">Cierre de hoy</a>
    </x-encabezado>
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr><th>Fecha</th><th class="num">Base</th><th class="num">Ingresos</th><th class="num">Egresos</th><th class="num">Esperado</th><th class="num">Contado</th><th class="num">Diferencia</th><th>Cerró</th><th>Estado</th></tr></thead>
            <tbody>
            @forelse ($cierres as $c)
                <tr>
                    <td><a href="{{ route('caja.cierre', ['fecha' => $c->fecha->toDateString()]) }}" class="link">{{ $c->fecha->format('d/m/Y') }}</a></td>
                    <td class="num">{{ F::pesos($c->base_inicial) }}</td><td class="num">{{ F::pesos($c->ingresos) }}</td><td class="num">{{ F::pesos($c->egresos) }}</td>
                    <td class="num">{{ F::pesos($c->efectivo_esperado) }}</td><td class="num">{{ F::pesos($c->efectivo_contado) }}</td>
                    <td class="num font-semibold {{ abs($c->diferencia) < 1 ? 'text-emerald-700' : 'text-red-700' }}">{{ F::pesos($c->diferencia) }}</td>
                    <td class="text-xs">{{ $c->user?->name }}</td>
                    <td><span class="badge {{ $c->abierto ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $c->abierto ? 'Reabierto' : 'Cerrado' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-10 text-center text-espresso-600">Aún no hay cierres.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $cierres->links() }}</div>
</x-layouts.app>
