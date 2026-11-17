@php use App\Support\Formato as F; $der = fn ($t) => $t !== 'texto'; $fmt = fn ($v, $t) => $t === 'pesos' ? F::pesos($v) : ($t === 'decimal' ? F::num($v, 2) : $v); @endphp
<x-layouts.app titulo="Reportes · Por operaciones">
    @include('reportes._pestanas', ['conAtajos' => true])
    <form class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[16rem_11rem_11rem_auto_1fr]">
        <div><label>Operación</label><select name="tipo" class="input">@foreach (\App\Services\ReporteFinancieroService::OPERACIONES as $k => $v)<option value="{{ $k }}" @selected($tipo === $k)>{{ $v }}</option>@endforeach</select></div>
        <div><label>Desde</label><input type="date" name="desde" value="{{ $desde }}" class="input"></div>
        <div><label>Hasta</label><input type="date" name="hasta" value="{{ $hasta }}" class="input"></div>
        <div class="flex items-end"><button class="btn-dark w-full"><x-icono n="buscar" class="size-4" /> Ver</button></div>
        <div class="flex items-end justify-end"><x-exportar conjunto="operaciones" :params="['tipo' => $tipo, 'desde' => $desde, 'hasta' => $hasta]" /></div>
    </form>

    <x-encabezado :texto="\App\Services\ReporteFinancieroService::OPERACIONES[$tipo].' · '.F::cuenta(count($o['filas']), 'registro', 'registros').' · total vigente '.F::pesos($o['total'])" />
    <div class="card overflow-x-auto">
        <table class="tabla">
            <thead><tr>@foreach ($o['columnas'] as [$c, $t])<th class="{{ $der($t) ? 'num' : '' }}">{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($o['filas'] as $f)
                <tr class="{{ in_array('Anulada', $f, true) || in_array('Anulado', $f, true) ? 'opacity-50' : '' }}">
                    @foreach ($f as $i => $v)<td class="{{ $der($o['columnas'][$i][1]) ? 'num' : '' }}">{{ $fmt($v, $o['columnas'][$i][1]) }}</td>@endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($o['columnas']) }}" class="py-10 text-center text-espresso-600">No hay registros en el periodo.</td></tr>
            @endforelse
            </tbody>
            @if ($o['filas'])
                <tfoot class="font-semibold"><tr class="border-t border-crema-200"><td colspan="{{ count($o['columnas']) - 1 }}" class="px-3 text-right">Total vigente</td><td class="num px-3">{{ F::pesos($o['total']) }}</td></tr></tfoot>
            @endif
        </table>
    </div>
</x-layouts.app>
