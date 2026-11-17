@php use App\Models\Configuracion as C; @endphp
<div class="enc">
    <div class="emp">{{ C::valor('empresa_nombre') }}</div>
    <div class="sub">NIT {{ C::valor('empresa_nit') }} · {{ C::valor('empresa_direccion') }} · {{ C::valor('empresa_telefono') }}</div>
    <div class="doc">{{ $documento }}</div>
</div>
<div class="pie">Generado el {{ now()->format('d/m/Y H:i') }} · Ricambio Caffè <span style="float:right">Página <span class="pag"></span></span></div>
