@php
    $fmt = fn ($v, $tipo) => match (true) {
        $v === null || $v === '' => '',
        $tipo === 'pesos' => '$ '.number_format((float) $v, 0, ',', '.'),
        $tipo === 'decimal' => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ','),
        $tipo === 'moneda' => number_format((float) $v, 4, ',', '.'),
        $tipo === 'numero' => number_format((float) $v, 0, ',', '.'),
        default => $v,
    };
    $derecha = fn ($tipo) => in_array($tipo, ['pesos', 'decimal', 'moneda', 'numero'], true);
@endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8">@include('pdf._estilos')</head>
<body>
@include('pdf._marco', ['documento' => $d['titulo']])
<h1>{{ $d['titulo'] }}</h1>
@if (! empty($d['subtitulo']))<p class="muted" style="margin:0 0 8px">{{ $d['subtitulo'] }}</p>@endif
<table class="datos">
    <thead><tr>@foreach ($d['columnas'] as [$nombre, $tipo])<th class="{{ $derecha($tipo) ? 'r' : '' }}">{{ $nombre }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($d['filas'] as $fila)
        <tr>@foreach ($d['columnas'] as $i => [, $tipo])<td class="{{ $derecha($tipo) ? 'r' : '' }}">{{ $fmt($fila[$i] ?? null, $tipo) }}</td>@endforeach</tr>
    @empty
        <tr><td colspan="{{ count($d['columnas']) }}" class="muted">Sin registros.</td></tr>
    @endforelse
    </tbody>
</table>
@if (! empty($d['resumen']))
    <table class="resumen"><tr>
        @foreach ($d['resumen'] as $k => $v)<td><span class="muted">{{ $k }}:</span> {{-- Conteos (enteros) sin signo; montos (decimales) en pesos --}}
            <b>{{ is_int($v) ? number_format($v, 0, ',', '.') : '$ '.number_format((float) $v, 0, ',', '.') }}</b></td>@endforeach
    </tr></table>
@endif
</body></html>
