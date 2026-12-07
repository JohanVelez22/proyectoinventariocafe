<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Maquina;
use App\Models\OrdenRepuesto;
use App\Models\OrdenServicio;
use App\Models\OrdenTrabajo;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Servicio;
use App\Support\Consecutivo;
use App\Support\Formato;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ciclo de vida de una orden de servicio del taller. Toda acción deja rastro en la bitácora
 * (orden_eventos) para reconstruir el historial completo de cada máquina.
 */
class OrdenServicioService
{
    public function __construct(private InventarioService $inventario, private PrecioService $precios) {}

    public function crear(Maquina $maquina, array $datos): OrdenServicio
    {
        return DB::transaction(function () use ($maquina, $datos) {
            $cliente = $maquina->loadMissing('cliente')->cliente;
            // ¿Reingreso dentro de la garantía de una orden anterior de la misma máquina?
            $enGarantia = OrdenServicio::where('maquina_id', $maquina->id)->where('estado', 'entregada')
                ->whereDate('garantia_hasta', '>=', now()->toDateString())->latest('id')->first();

            $orden = OrdenServicio::create($datos + [
                'numero' => Consecutivo::siguiente('orden'),
                'codigo_consulta' => Consecutivo::codigoConsulta(),
                'maquina_id' => $maquina->id,
                'cliente_id' => $cliente->id,
                'lista_precio_id' => $cliente->lista_precio_id,
                'estado' => 'recibida',
                'garantia_dias' => (int) Configuracion::valor('garantia_dias'),
                'orden_garantia_de_id' => $enGarantia?->id,
                'user_id' => auth()->id(),
            ]);

            $this->evento($orden, 'estado', 'Orden recibida. Falla reportada: '.$orden->falla_reportada, null, 'recibida');
            if ($enGarantia) {
                $this->evento($orden, 'nota', "Atención: la máquina está en garantía por la orden {$enGarantia->numero} (vence {$enGarantia->garantia_hasta->format('d/m/Y')}).");
            }

            return $orden;
        });
    }

    public function cambiarEstado(OrdenServicio $orden, string $nuevo, ?string $nota = null): void
    {
        if (! array_key_exists($nuevo, OrdenServicio::ESTADOS)) {
            throw ValidationException::withMessages(['estado' => 'Estado no válido.']);
        }
        if (! $orden->abierta) {
            throw ValidationException::withMessages(['estado' => 'La orden ya está cerrada.']);
        }
        if ($nuevo === 'entregada') {
            $this->entregar($orden, $nota);

            return;
        }

        DB::transaction(function () use ($orden, $nuevo, $nota) {
            $orden = $this->bloquearAbierta($orden);
            $anterior = $orden->estado;
            if ($nuevo === 'cancelada') {
                // Los repuestos vuelven al inventario
                foreach ($orden->repuestos as $r) {
                    $this->inventario->entrada($r->producto, $r->cantidad, 0, 'devolucion_servicio', $orden, "Cancelación {$orden->numero}");
                }
                $orden->repuestos()->delete();
                $orden->trabajos()->delete();
                $this->recalcular($orden);
                $abonado = (float) $orden->pagos()->where('anulado', false)->sum('monto');
                if ($abonado > 0) {
                    foreach ($orden->pagos()->where('anulado', false)->get() as $pago) {
                        app(CajaService::class)->anularPago($pago, "Cancelación {$orden->numero}");
                    }
                    $this->evento($orden, 'pago', 'Abonos anulados por cancelación: devolver '.Formato::pesos($abonado).' al cliente.');
                }
            }
            $orden->update(['estado' => $nuevo]);
            $this->evento($orden, 'estado', $nota ?: 'Cambio de estado a '.OrdenServicio::ESTADOS[$nuevo].'.', $anterior, $nuevo);
        });
    }

    private function entregar(OrdenServicio $orden, ?string $nota): void
    {
        DB::transaction(function () use ($orden, $nota) {
            $orden = $this->bloquearAbierta($orden);
            $anterior = $orden->estado;
            $orden->update([
                'estado' => 'entregada',
                'fecha_entrega' => now(),
                'garantia_hasta' => $orden->garantia_dias > 0 ? now()->addDays($orden->garantia_dias)->toDateString() : null,
            ]);

            // Próximo mantenimiento preventivo sugerido por el servicio realizado con menor periodicidad
            $dias = Servicio::whereIn('id', $orden->trabajos()->whereNotNull('servicio_id')->pluck('servicio_id'))
                ->whereNotNull('dias_proximo_mantenimiento')->min('dias_proximo_mantenimiento');
            if ($dias) {
                $orden->maquina->update(['proximo_mantenimiento' => now()->addDays($dias)->toDateString()]);
            }

            $detalle = 'Máquina entregada al cliente.'.($orden->garantia_hasta ? ' Garantía hasta '.$orden->garantia_hasta->format('d/m/Y').'.' : '');
            if ($orden->saldo > 0) {
                $detalle .= ' Queda saldo pendiente de '.Formato::pesos($orden->saldo).'.';
            }
            $this->evento($orden, 'estado', trim(($nota ? $nota.' ' : '').$detalle), $anterior, 'entregada');
        });
    }

    public function agregarRepuesto(OrdenServicio $orden, Producto $producto, float $cantidad, ?float $precio = null): OrdenRepuesto
    {
        $this->asegurarAbierta($orden);

        return DB::transaction(function () use ($orden, $producto, $cantidad, $precio) {
            $orden = $this->bloquearAbierta($orden);
            $precio ??= $this->precios->precio($producto, $orden->listaPrecio);
            app(VentaService::class)->validarPiso($producto, $precio, $orden->listaPrecio);
            $mov = $this->inventario->salida($producto, $cantidad, 'salida_servicio', $orden, $orden->numero);
            $r = $orden->repuestos()->create([
                'producto_id' => $producto->id,
                'descripcion' => $producto->descripcion,
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'costo_unitario' => $mov->costo_unitario,
                'total' => round($cantidad * $precio, 2),
            ]);
            $this->recalcular($orden);
            $this->evento($orden, 'repuesto', "Repuesto agregado: {$cantidad} × {$producto->codigo} {$producto->descripcion} a ".Formato::pesos($precio).'.');

            return $r;
        });
    }

    public function quitarRepuesto(OrdenServicio $orden, OrdenRepuesto $r): void
    {
        $this->asegurarAbierta($orden);
        DB::transaction(function () use ($orden, $r) {
            $orden = $this->bloquearAbierta($orden);
            if (! $orden->repuestos()->whereKey($r->id)->exists()) { // ya lo retiró otra persona: no devolver dos veces
                return;
            }
            $this->inventario->entrada($r->producto, $r->cantidad, 0, 'devolucion_servicio', $orden, "Retirado de {$orden->numero}");
            $this->evento($orden, 'repuesto', "Repuesto retirado y devuelto al inventario: {$r->cantidad} × {$r->descripcion}.");
            $r->delete();
            $this->recalcular($orden);
        });
    }

    public function agregarTrabajo(OrdenServicio $orden, array $datos): OrdenTrabajo
    {
        $this->asegurarAbierta($orden);

        return DB::transaction(function () use ($orden, $datos) {
            $servicio = ! empty($datos['servicio_id']) ? Servicio::find($datos['servicio_id']) : null;
            $cant = (float) ($datos['cantidad'] ?? 1) ?: 1;
            $valor = isset($datos['valor_unitario']) && $datos['valor_unitario'] !== '' ? (float) $datos['valor_unitario'] : (float) ($servicio?->tarifa ?? 0);
            $t = $orden->trabajos()->create([
                'servicio_id' => $servicio?->id,
                'tecnico_id' => $datos['tecnico_id'] ?? $orden->tecnico_id,
                'descripcion' => $datos['descripcion'] ?: ($servicio?->nombre ?? 'Mano de obra'),
                'cantidad' => $cant,
                'valor_unitario' => $valor,
                'total' => round($cant * $valor, 2),
            ]);
            $this->recalcular($orden);
            $this->evento($orden, 'trabajo', "Mano de obra: {$t->descripcion} ({$cant} × ".Formato::pesos($valor).').');

            return $t;
        });
    }

    public function quitarTrabajo(OrdenServicio $orden, OrdenTrabajo $t): void
    {
        $this->asegurarAbierta($orden);
        DB::transaction(function () use ($orden, $t) {
            $this->evento($orden, 'trabajo', "Mano de obra retirada: {$t->descripcion}.");
            $t->delete();
            $this->recalcular($orden);
        });
    }

    public function registrarPago(OrdenServicio $orden, float $monto, string $metodo, ?string $referencia = null): Pago
    {
        $pago = DB::transaction(function () use ($orden, $monto, $metodo, $referencia) {
            // El saldo se revisa con la orden bloqueada: dos abonos simultáneos no pueden pasarse del total
            $orden = OrdenServicio::query()->lockForUpdate()->findOrFail($orden->id)->load('pagos');
            if ($orden->estado === 'cancelada') {
                throw ValidationException::withMessages(['monto' => 'La orden está cancelada.']);
            }
            if ($monto <= 0 || $monto > $orden->saldo + 0.01) {
                throw ValidationException::withMessages(['monto' => 'El abono debe ser mayor a 0 y no superar el saldo ('.Formato::pesos($orden->saldo).').']);
            }

            $pago = $orden->pagos()->create([
                'fecha' => now()->toDateString(), 'monto' => $monto, 'metodo' => $metodo,
                'referencia' => $referencia, 'user_id' => auth()->id(),
            ]);
            app(CajaService::class)->ingresoPorPago($pago);

            return $pago;
        });
        $this->evento($orden, 'pago', 'Abono de '.Formato::pesos($monto).' ('.(Pago::METODOS[$metodo] ?? $metodo).').');

        return $pago;
    }

    public function recalcular(OrdenServicio $orden): void
    {
        $mo = (float) $orden->trabajos()->sum('total');
        $rep = (float) $orden->repuestos()->sum('total');
        $costo = (float) $orden->repuestos()->selectRaw('COALESCE(SUM(cantidad * costo_unitario), 0) as c')->value('c');
        $desc = min((float) $orden->descuento, $mo + $rep);
        $orden->update([
            'total_mano_obra' => $mo, 'total_repuestos' => $rep, 'costo_repuestos' => round($costo, 2),
            'descuento' => $desc, 'total' => $mo + $rep - $desc,
        ]);
    }

    public function evento(OrdenServicio $orden, string $tipo, string $detalle, ?string $anterior = null, ?string $nuevo = null): void
    {
        $orden->eventos()->create([
            'tipo' => $tipo, 'detalle' => $detalle, 'estado_anterior' => $anterior,
            'estado_nuevo' => $nuevo, 'user_id' => auth()->id(),
        ]);
    }

    private function asegurarAbierta(OrdenServicio $orden): void
    {
        if (! $orden->abierta) {
            throw ValidationException::withMessages(['orden' => 'La orden está cerrada; no se puede modificar.']);
        }
    }

    /** Dentro de una transacción: bloquea la orden y vuelve a revisar que siga abierta (otra persona pudo cerrarla). */
    private function bloquearAbierta(OrdenServicio $orden): OrdenServicio
    {
        $orden = OrdenServicio::query()->lockForUpdate()->findOrFail($orden->id);
        $this->asegurarAbierta($orden);

        return $orden;
    }
}
