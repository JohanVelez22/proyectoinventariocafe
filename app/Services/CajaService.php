<?php

namespace App\Services;

use App\Models\CierreCaja;
use App\Models\ConceptoCaja;
use App\Models\MovimientoCaja;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Support\Formato;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Libro de caja. Reglas:
 * - Todo pago de venta u orden genera su ingreso; toda compra pagada genera su egreso.
 * - Un día cerrado no admite movimientos nuevos ni anulaciones (el administrador puede reabrirlo).
 * - Nada se borra: los movimientos se anulan con motivo.
 */
class CajaService
{
    public const METODOS = Pago::METODOS;

    public function diaCerrado(string $fecha): bool
    {
        return CierreCaja::whereDate('fecha', $fecha)->where('abierto', false)->exists();
    }

    public function asegurarAbierto(string $fecha): void
    {
        if ($this->diaCerrado($fecha)) {
            throw ValidationException::withMessages(['caja' => 'La caja del '.date('d/m/Y', strtotime($fecha)).
                ' ya está cerrada. Un administrador debe reabrirla para registrar o anular movimientos de ese día.']);
        }
    }

    public function registrar(string $tipo, ConceptoCaja $concepto, float $monto, string $metodo, ?string $fecha = null,
        ?string $tercero = null, ?string $descripcion = null, ?Model $origen = null): MovimientoCaja
    {
        $fecha ??= now()->toDateString();
        if ($monto <= 0) {
            throw ValidationException::withMessages(['monto' => 'El monto debe ser mayor a cero.']);
        }
        if ($concepto->tipo !== $tipo) {
            throw ValidationException::withMessages(['concepto_caja_id' => 'El concepto no corresponde a un '.$tipo.'.']);
        }
        $this->asegurarAbierto($fecha);

        return MovimientoCaja::create([
            'fecha' => $fecha, 'tipo' => $tipo, 'concepto_caja_id' => $concepto->id, 'metodo' => $metodo,
            'monto' => round($monto, 2), 'tercero' => $tercero, 'descripcion' => $descripcion,
            'origen_type' => $origen?->getMorphClass(), 'origen_id' => $origen?->getKey(), 'user_id' => auth()->id(),
        ]);
    }

    /** Ingreso de caja por un pago de venta u orden de servicio. */
    public function ingresoPorPago(Pago $pago): MovimientoCaja
    {
        $pago->loadMissing('pagable.cliente');
        $esOrden = $pago->pagable instanceof OrdenServicio;

        return $this->registrar('ingreso', ConceptoCaja::porClave($esOrden ? 'taller' : 'venta'), $pago->monto, $pago->metodo,
            $pago->fecha->toDateString(), $pago->pagable->cliente->nombre,
            ($esOrden ? 'Abono orden ' : 'Pago venta ').$pago->pagable->numero.($pago->referencia ? ' · '.$pago->referencia : ''), $pago);
    }

    /** Anula un pago y su ingreso de caja (respetando el cierre del día en que entró el dinero). */
    public function anularPago(Pago $pago, string $motivo): void
    {
        if ($pago->anulado) {
            return;
        }
        DB::transaction(function () use ($pago, $motivo) {
            $mov = $pago->movimientoCaja;
            $this->asegurarAbierto(($mov?->fecha ?? $pago->fecha)->toDateString());
            $pago->update(['anulado' => true, 'referencia' => mb_substr(trim(($pago->referencia ? $pago->referencia.' · ' : '').'ANULADO: '.$motivo), 0, 80)]);
            $mov?->update(['anulado' => true, 'motivo_anulacion' => $motivo]);
        });
    }

    /** Anula un movimiento manual. Los automáticos se anulan desde su origen (venta, orden o compra). */
    public function anular(MovimientoCaja $mov, string $motivo, bool $desdeOrigen = false): void
    {
        if ($mov->anulado) {
            return;
        }
        if ($mov->origen_type && ! $desdeOrigen) {
            throw ValidationException::withMessages(['motivo' => 'Este movimiento viene de '.($mov->origen_type === 'compra' ? 'una compra' : 'un pago').
                '; anúlelo desde allí para que todo quede consistente.']);
        }
        $this->asegurarAbierto($mov->fecha->toDateString());
        $mov->update(['anulado' => true, 'motivo_anulacion' => $motivo]);
    }

    /** Totales del día: ingresos/egresos por método y efectivo esperado en caja. */
    public function resumen(string $fecha, ?float $baseInicial = null): array
    {
        $movs = MovimientoCaja::vigentes()->whereDate('fecha', $fecha)->get();
        $porMetodo = [];
        foreach (self::METODOS as $k => $nombre) {
            $porMetodo[$k] = [
                'nombre' => $nombre,
                'ingresos' => round((float) $movs->where('metodo', $k)->where('tipo', 'ingreso')->sum('monto'), 2),
                'egresos' => round((float) $movs->where('metodo', $k)->where('tipo', 'egreso')->sum('monto'), 2),
            ];
        }
        $baseInicial ??= $this->baseSugerida($fecha);
        $ingresos = round((float) $movs->where('tipo', 'ingreso')->sum('monto'), 2);
        $egresos = round((float) $movs->where('tipo', 'egreso')->sum('monto'), 2);

        return [
            'fecha' => $fecha,
            'base_inicial' => $baseInicial,
            'ingresos' => $ingresos,
            'egresos' => $egresos,
            'neto' => round($ingresos - $egresos, 2),
            'por_metodo' => $porMetodo,
            'efectivo_esperado' => round($baseInicial + $porMetodo['efectivo']['ingresos'] - $porMetodo['efectivo']['egresos'], 2),
            'movimientos' => $movs->count(),
        ];
    }

    /** La base de hoy es lo que se dejó en caja en el último cierre anterior. */
    public function baseSugerida(string $fecha): float
    {
        return (float) (CierreCaja::whereDate('fecha', '<', $fecha)->latest('fecha')->value('base_siguiente') ?? 0);
    }

    public function cerrar(string $fecha, float $baseInicial, float $contado, float $baseSiguiente, ?string $observaciones = null): CierreCaja
    {
        if ($fecha > now()->toDateString()) {
            throw ValidationException::withMessages(['fecha' => 'No se puede cerrar un día que aún no ha pasado.']);
        }
        if ($baseSiguiente > $contado) {
            throw ValidationException::withMessages(['base_siguiente' => 'La base que queda en caja no puede ser mayor que el efectivo contado.']);
        }

        return DB::transaction(function () use ($fecha, $baseInicial, $contado, $baseSiguiente, $observaciones) {
            $r = $this->resumen($fecha, $baseInicial);
            $diferencia = round($contado - $r['efectivo_esperado'], 2);
            if (abs($diferencia) >= 1 && ! $observaciones) {
                throw ValidationException::withMessages(['observaciones' => 'Hay una diferencia de '.Formato::pesos($diferencia).
                    ' entre lo contado y lo esperado: explique el motivo en observaciones.']);
            }

            return CierreCaja::updateOrCreate(['fecha' => $fecha], [
                'base_inicial' => $baseInicial, 'ingresos' => $r['ingresos'], 'egresos' => $r['egresos'],
                'por_metodo' => $r['por_metodo'], 'efectivo_esperado' => $r['efectivo_esperado'], 'efectivo_contado' => $contado,
                'diferencia' => $diferencia, 'base_siguiente' => $baseSiguiente, 'movimientos' => $r['movimientos'],
                'observaciones' => $observaciones, 'abierto' => false, 'user_id' => auth()->id(),
            ]);
        });
    }

    public function reabrir(CierreCaja $cierre): void
    {
        $cierre->update(['abierto' => true]);
    }
}
