@props(['titulo' => ''])
@php use App\Models\Configuracion as C; @endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
    {{-- Tirilla para impresora térmica de 80 mm (área útil ~72 mm) --}}
    <style>
        @page { size: 80mm auto; margin: 2mm 3mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: #fff; color: #000; font: 9pt/1.25 'DejaVu Sans Mono', 'Consolas', 'Courier New', monospace; }
        .tirilla { width: 72mm; margin: 0 auto; padding: 2mm 0; }
        .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
        .grande { font-size: 11pt; } .chico { font-size: 7.5pt; }
        .sep { border-top: 1px dashed #000; margin: 4px 0; }
        .doble { border-top: 2px solid #000; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        .titulo { background: #000; color: #fff; text-align: center; font-weight: bold; padding: 2px 0; margin: 4px 0; letter-spacing: 1px; }
        .acciones { width: 72mm; margin: 12px auto; display: flex; gap: 8px; font-family: system-ui, sans-serif; }
        .acciones button { flex: 1; padding: 8px; border: 1px solid #333; background: #fff; border-radius: 6px; cursor: pointer; font-size: 13px; }
        @media print { .acciones { display: none; } }
    </style>
</head>
<body>
    <div class="tirilla">
        <div class="c">
            <div class="b grande">{{ mb_strtoupper(C::valor('empresa_nombre')) }}</div>
            <div class="chico">NIT {{ C::valor('empresa_nit') }}</div>
            <div class="chico">{{ C::valor('empresa_direccion') }}</div>
            <div class="chico">Tel. {{ C::valor('empresa_telefono') }}</div>
        </div>
        <div class="titulo">{{ mb_strtoupper($titulo) }}</div>
        {{ $slot }}
        <div class="sep"></div>
        <div class="c chico">Impreso {{ now()->format('d/m/Y H:i') }}<br>¡Gracias por su confianza!</div>
    </div>
    <div class="acciones"><button onclick="window.print()">Imprimir</button><button onclick="window.close()">Cerrar</button></div>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
