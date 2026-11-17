<?php

namespace App\Services;

use App\Models\Importacion;
use App\Models\Maquina;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Support\Formato;

/**
 * Avisos calculados al momento (no se guardan): lo que requiere atención según el rol.
 * nivel: alerta (rojo) | aviso (ámbar) | info (azul). La "huella" cambia cuando cambia el contenido,
 * así el navegador sabe si el aviso ya fue leído.
 */
class NotificacionService
{
    public function para(User $u): array
    {
        $avisos = [];
        $hoy = now()->toDateString();
        $tecnicoId = $u->rol === 'tecnico' ? $u->tecnico?->id : null;
        $ordenes = fn () => OrdenServicio::abiertas()->when($tecnicoId, fn ($q) => $q->where('tecnico_id', $tecnicoId));

        // Taller: órdenes atrasadas, listas para entregar y esperando repuesto
        $atrasadas = $ordenes()->whereNotNull('fecha_estimada')->whereDate('fecha_estimada', '<', $hoy)->count();
        if ($atrasadas) {
            $avisos[] = $this->aviso('atrasadas', 'alerta', Formato::cuenta($atrasadas, 'orden atrasada', 'órdenes atrasadas'),
                'Pasó la fecha de entrega prometida al cliente.', route('ordenes.index', ['estado' => 'abiertas']), $atrasadas);
        }
        $listas = $ordenes()->where('estado', 'lista')->count();
        if ($listas) {
            $avisos[] = $this->aviso('listas', 'info', Formato::cuenta($listas, 'máquina lista', 'máquinas listas').' para entregar',
                'Avise al cliente que puede recogerla.', route('ordenes.index', ['estado' => 'lista']), $listas);
        }
        $esperando = $ordenes()->where('estado', 'esperando_repuesto')->count();
        if ($esperando) {
            $avisos[] = $this->aviso('esperando', 'aviso', Formato::cuenta($esperando, 'orden espera', 'órdenes esperan').' repuesto',
                'Revise si el repuesto ya llegó al inventario.', route('ordenes.index', ['estado' => 'esperando_repuesto']), $esperando);
        }

        // Mantenimientos preventivos vencidos o de los próximos 7 días
        $preventivos = Maquina::whereNotNull('proximo_mantenimiento')->whereDate('proximo_mantenimiento', '<=', now()->addDays(7)->toDateString())->count();
        if ($preventivos) {
            $avisos[] = $this->aviso('preventivos', 'aviso', Formato::cuenta($preventivos, 'mantenimiento preventivo', 'mantenimientos preventivos').' por programar',
                'Vencidos o para los próximos 7 días: contacte al cliente.', route('maquinas.index', ['preventivo' => 1]), $preventivos);
        }

        if ($u->tieneRol('vendedor')) {
            $agotados = Producto::activos()->where('es_servicio', false)->where('stock', '<=', 0)->count();
            $bajos = Producto::stockBajo()->where('stock', '>', 0)->count();
            if ($agotados) {
                $avisos[] = $this->aviso('agotados', 'alerta', Formato::cuenta($agotados, 'repuesto agotado', 'repuestos agotados'),
                    'Sin unidades disponibles para vender ni para el taller.', route('productos.index', ['estado' => 'agotado']), $agotados);
            }
            if ($bajos) {
                $avisos[] = $this->aviso('bajos', 'aviso', Formato::cuenta($bajos, 'repuesto', 'repuestos').' en stock mínimo',
                    'Conviene incluirlos en el próximo pedido.', route('productos.index', ['estado' => 'bajo']), $bajos);
            }

            $cartera = Venta::where('estado', 'activa')->with('pagos')->get()->filter(fn ($v) => $v->saldo > 0);
            $porCobrarTaller = OrdenServicio::where('estado', 'entregada')->with('pagos')->get()->filter(fn ($o) => $o->saldo > 0);
            $monto = $cartera->sum('saldo') + $porCobrarTaller->sum('saldo');
            if ($monto > 0) {
                $avisos[] = $this->aviso('cartera', 'info', 'Cartera por cobrar: '.Formato::pesos($monto),
                    Formato::cuenta($cartera->count(), 'venta', 'ventas').' y '.Formato::cuenta($porCobrarTaller->count(), 'orden entregada', 'órdenes entregadas').' con saldo.',
                    route('ventas.index'), (int) round($monto));
            }
        }

        if ($u->rol === 'admin') {
            $borradores = Importacion::where('estado', 'borrador')->count();
            if ($borradores) {
                $avisos[] = $this->aviso('borradores', 'info', Formato::cuenta($borradores, 'importación', 'importaciones').' sin recibir',
                    'La mercancía aún no ha entrado al inventario.', route('importaciones.index'), $borradores);
            }
            $ultimo = collect(app(RespaldoService::class)->listar())->first();
            if (! $ultimo || $ultimo['fecha'] < now()->subDays(2)->timestamp) {
                $avisos[] = $this->aviso('respaldo', 'alerta', $ultimo ? 'El último respaldo tiene más de 2 días' : 'Aún no hay respaldos',
                    'Cree uno ahora y descárguelo fuera del equipo.', route('respaldos.index'), $ultimo['fecha'] ?? 0);
            }
        }

        $orden = ['alerta' => 0, 'aviso' => 1, 'info' => 2];
        usort($avisos, fn ($a, $b) => $orden[$a['nivel']] <=> $orden[$b['nivel']]);

        return $avisos;
    }

    private function aviso(string $clave, string $nivel, string $titulo, string $detalle, string $url, int|float $valor): array
    {
        return ['id' => $clave.'-'.substr(md5($titulo.$valor.now()->toDateString()), 0, 8), 'nivel' => $nivel,
            'titulo' => $titulo, 'detalle' => $detalle, 'url' => $url];
    }
}
