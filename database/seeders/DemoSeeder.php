<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\ConceptoCaja;
use App\Models\ListaPrecio;
use App\Models\Maquina;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\Tecnico;
use App\Models\User;
use App\Services\CajaService;
use App\Services\CompraService;
use App\Services\OrdenServicioService;
use App\Services\VentaService;
use App\Support\Auditoria;
use App\Support\Consecutivo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Datos de demostración realistas: ~6 semanas de operación simulando la fecha día por día, para que
 * ventas, abonos, gastos, compras, kardex y cierres de caja pasen por los mismos servicios que usa el
 * sistema y queden cuadrados. Siempre genera lo mismo (semilla fija).
 *   php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    private array $clientes = [];

    private array $maquinas = [];

    public function run(): void
    {
        Auditoria::sinRegistro(fn () => $this->cargar());
    }

    private function cargar(): void
    {
        if (Cliente::where('documento', '900111222-3')->exists()) {
            $this->command?->warn('Los datos de demostración ya están cargados.');

            return;
        }
        mt_srand(2026);
        $admin = User::where('rol', 'admin')->first();
        auth()->login($admin);

        $this->usuariosYTecnicos();
        $this->clientesYMaquinas();
        $proveedorNacional = Proveedor::firstOrCreate(['nombre' => 'Repuestos Industriales del Café S.A.S.'], [
            'tipo' => 'nacional', 'documento' => '900555666-1', 'pais' => 'Colombia', 'ciudad' => 'Bogotá', 'moneda' => 'COP',
            'telefono' => '601 000 0000', 'email' => 'ventas@repuestoscafe.test', 'notas' => 'Despacho en 48 horas. Crédito a 30 días.',
        ]);

        $hoy = now()->startOfDay();
        $inicio = $hoy->copy()->subDays(42);
        $abiertas = [];

        for ($dia = $inicio->copy(); $dia->lt($hoy); $dia->addDay()) {
            if ($dia->isSunday()) {
                continue;
            }
            Carbon::setTestNow($dia->copy()->setTime(mt_rand(8, 11), mt_rand(0, 59)));

            // Gastos del día
            if ($dia->day === 1 || $dia->equalTo($inicio)) {
                $this->gasto('Arriendo', 1200000, 'transferencia', 'Arriendo del local', 'Inmobiliaria Centro');
            }
            if ($dia->day === 10) {
                $this->gasto('Servicios públicos', mt_rand(180, 260) * 1000, 'transferencia', 'Energía, agua e internet', 'Empresas públicas');
            }
            if ($dia->day === 28) {
                $this->gasto('Nómina y honorarios', 850000, 'transferencia', 'Medio tiempo auxiliar de taller', 'Nómina');
            }
            if (mt_rand(1, 4) === 1) {
                $this->gasto('Transporte y envíos', mt_rand(8, 35) * 1000, 'efectivo', 'Domicilio de repuestos', 'Mensajería');
            }

            // Compras nacionales
            if ($dia->equalTo($inicio->copy()->addDays(8))) {
                $this->compra($proveedorNacional, 'contado', ['400813' => [20, 650], '524769' => [50, 320], '617160/22' => [4, 52000]]);
            }
            if ($dia->equalTo($inicio->copy()->addDays(25))) {
                $c = $this->compra($proveedorNacional, 'credito', ['400615' => [3, 185000], '516528' => [30, 1700], '620268' => [2, 41000]]);
                $this->pagoPendiente = [$c->id, round($c->total * 0.6)]; // abono al proveedor 9 días después
            }
            if ($this->pagoPendiente && $dia->equalTo($inicio->copy()->addDays(34))) {
                [$id, $monto] = $this->pagoPendiente;
                app(CompraService::class)->pagar(Compra::find($id), $monto, 'transferencia');
                $this->pagoPendiente = null;
            }

            // Ventas de mostrador
            foreach (range(1, mt_rand(2, 5)) as $_) {
                Carbon::setTestNow($dia->copy()->setTime(mt_rand(9, 17), mt_rand(0, 59)));
                $this->venta();
            }

            // Taller: recibir, avanzar y entregar
            if (mt_rand(1, 3) === 1) {
                $abiertas[] = $this->recibirMaquina();
            }
            foreach ($abiertas as $k => $id) {
                $orden = OrdenServicio::find($id);
                $dias = $orden->fecha_ingreso->diffInDays($dia);
                if ($dias >= 1 && $orden->estado === 'recibida') {
                    $this->diagnosticarYReparar($orden);
                } elseif ($dias >= 4 && $orden->estado === 'en_reparacion') {
                    app(OrdenServicioService::class)->cambiarEstado($orden, 'lista', 'Pruebas de presión y extracción correctas.');
                } elseif ($dias >= 5 && $orden->estado === 'lista') {
                    $orden->load('pagos');
                    if ($orden->saldo > 0 && mt_rand(1, 5) > 1) {
                        app(OrdenServicioService::class)->registrarPago($orden, $orden->saldo, mt_rand(0, 1) ? 'efectivo' : 'nequi');
                    }
                    app(OrdenServicioService::class)->cambiarEstado($orden->fresh(), 'entregada');
                    unset($abiertas[$k]);
                }
            }

            // Cierre de caja del día (algunos con una pequeña diferencia explicada)
            Carbon::setTestNow($dia->copy()->setTime(19, 0));
            $caja = app(CajaService::class);
            $r = $caja->resumen($dia->toDateString());
            $diferencia = mt_rand(1, 12) === 1 ? -mt_rand(1, 5) * 1000 : 0;
            $diferencia = $r['efectivo_esperado'] + $diferencia < 0 ? 0 : $diferencia;
            $contado = max(0, $r['efectivo_esperado'] + $diferencia);
            $caja->cerrar($dia->toDateString(), $r['base_inicial'], $contado, min(200000, $contado),
                $diferencia ? 'Faltante en arqueo: posible vuelto mal entregado.' : null);
        }

        // Hoy: caja abierta con un par de ventas y una orden recién recibida
        Carbon::setTestNow();
        $this->venta();
        $this->recibirMaquina();
        auth()->logout();
    }

    private ?array $pagoPendiente = null;

    private function usuariosYTecnicos(): void
    {
        foreach ([['Carlos Ramírez', 'tecnico@ricambio.test', 'Espresso tradicional y molinos', 30], ['Diana Patiño', 'tecnica2@ricambio.test', 'Superautomáticas', 30]] as [$nombre, $email, $esp, $com]) {
            $u = User::updateOrCreate(['email' => $email], ['name' => $nombre, 'password' => 'Tecnico2026!', 'rol' => 'tecnico']);
            Tecnico::updateOrCreate(['nombre' => $nombre], ['user_id' => $u->id, 'telefono' => '300 000 00'.mt_rand(10, 99), 'especialidad' => $esp, 'comision_pct' => $com]);
        }
        User::updateOrCreate(['email' => 'ventas@ricambio.test'], ['name' => 'Laura Vendedora', 'password' => 'Ventas2026!', 'rol' => 'vendedor']);
    }

    private function clientesYMaquinas(): void
    {
        $lista = fn (string $c) => ListaPrecio::where('codigo', $c)->value('id');
        $datos = [
            ['empresa', 'NIT', '900111222-3', 'Café de la Plaza S.A.S.', 'Laura Gómez', '310 000 0001', 'Pereira', 'CLIENTE'],
            ['empresa', 'NIT', '901222333-4', 'Tostadores del Quindío', 'Andrés Mejía', '310 000 0005', 'Armenia', 'CLIENTE'],
            ['empresa', 'NIT', '900777888-9', 'Panadería La Espiga', 'Rosa Cárdenas', '310 000 0006', 'Pereira', 'CLIENTE'],
            ['tecnico', 'CC', '10123456', 'Andrés Técnico Independiente', null, '311 000 0002', 'Dosquebradas', 'TECNICO'],
            ['tecnico', 'CC', '10987654', 'Jhon Mantenimientos', null, '311 000 0007', 'Santa Rosa', 'TECNICO'],
            ['distribuidor', 'NIT', '901333444-5', 'Repuestos Eje Cafetero Ltda.', 'Mario Ruiz', '312 000 0003', 'Manizales', 'DISTRIBUIDOR'],
            ['usuario_final', 'CC', '42000111', 'María Fernanda López', null, '313 000 0004', 'Pereira', 'PUBLICO'],
            ['usuario_final', 'CC', '18500222', 'Jorge Iván Ospina', null, '313 000 0008', 'Pereira', 'PUBLICO'],
        ];
        foreach ($datos as [$tipo, $td, $doc, $nombre, $contacto, $tel, $ciudad, $l]) {
            $this->clientes[] = Cliente::updateOrCreate(['documento' => $doc], [
                'tipo' => $tipo, 'tipo_documento' => $td, 'nombre' => $nombre, 'contacto' => $contacto,
                'telefono' => $tel, 'ciudad' => $ciudad, 'lista_precio_id' => $lista($l),
            ])->id;
        }
        $this->clientes[] = Cliente::where('documento', '222222222222')->value('id'); // mostrador

        $equipos = [
            [0, 'espresso', 'La Cimbali', 'M39 Dosatron', 'M39-2018-0042', 2], [0, 'molino', 'Fiorenzato', 'F64 EVO', 'F64-77812', null],
            [1, 'espresso', 'Nuova Simonelli', 'Appia II', 'NS-APP-55120', 2], [1, 'molino', 'Mazzer', 'Super Jolly', 'MZ-SJ-33071', null],
            [2, 'espresso', 'Astoria', 'Core 600', 'AST-C6-9031', 2], [2, 'superautomatica', 'Saeco', 'Aulika Top', 'SAE-AU-1188', null],
            [6, 'espresso', 'Gaggia', 'Classic Pro', 'GG-CP-4410', 1], [7, 'espresso', 'Rancilio', 'Silvia', 'RAN-SV-2203', 1],
        ];
        foreach ($equipos as [$ci, $tipo, $marca, $modelo, $serie, $grupos]) {
            $this->maquinas[] = Maquina::firstOrCreate(['serie' => $serie], [
                'cliente_id' => $this->clientes[$ci], 'tipo' => $tipo, 'marca' => $marca, 'modelo' => $modelo,
                'grupos' => $grupos, 'voltaje' => '220V', 'ubicacion' => 'Sede principal',
            ])->id;
        }
    }

    private function venta(): void
    {
        $cliente = Cliente::find($this->clientes[array_rand($this->clientes)]);
        $productos = $this->mezclar(Producto::where('stock', '>=', 2)->where('precio_publico', '>', mt_rand(0, 2) ? 25000 : 0)->orderBy('id')->get())->take(mt_rand(1, 3));
        if ($productos->isEmpty()) {
            return;
        }
        $items = $productos->map(fn ($p) => ['producto_id' => $p->id, 'cantidad' => $p->precio_publico > 25000 || $p->stock < 6 ? 1 : mt_rand(1, 4)])->all();
        $ventas = app(VentaService::class);
        $venta = $ventas->crear($cliente, $items);
        $metodo = ['efectivo', 'efectivo', 'transferencia', 'nequi', 'tarjeta'][mt_rand(0, 4)];
        // La mayoría paga completo; algunos clientes empresa quedan con saldo (crédito)
        $monto = $cliente->tipo === 'empresa' && mt_rand(1, 3) === 1 ? round($venta->total * 0.5, -2) : $venta->total;
        if ($monto > 0) {
            $ventas->registrarPago($venta, $monto, $metodo);
        }
    }

    private function recibirMaquina(): int
    {
        $maquina = Maquina::find($this->maquinas[array_rand($this->maquinas)]);
        if ($maquina->ordenes()->abiertas()->exists()) {
            $maquina = $this->mezclar(Maquina::whereNotIn('id', OrdenServicio::abiertas()->pluck('maquina_id'))->orderBy('id')->get())->first() ?? $maquina;
        }
        $fallas = ['Gotea por el portafiltro', 'No calienta la caldera', 'La bomba hace ruido y no da presión', 'Molienda irregular',
            'Fuga de vapor por la lanza', 'Mantenimiento preventivo programado', 'No enciende'];

        return app(OrdenServicioService::class)->crear($maquina, [
            'tecnico_id' => $this->mezclar(Tecnico::orderBy('id')->get())->first()->id,
            'tipo' => mt_rand(1, 4) === 1 ? 'preventivo' : 'correctivo',
            'prioridad' => mt_rand(1, 5) === 1 ? 'alta' : 'normal',
            'fecha_ingreso' => now()->toDateString(),
            'fecha_estimada' => now()->addDays(5)->toDateString(),
            'falla_reportada' => $fallas[array_rand($fallas)],
            'accesorios_recibidos' => mt_rand(0, 1) ? '2 portafiltros' : null,
        ])->id;
    }

    private function diagnosticarYReparar(OrdenServicio $orden): void
    {
        $svc = app(OrdenServicioService::class);
        $svc->cambiarEstado($orden, 'diagnostico', 'Revisión inicial del equipo.');
        $servicio = $this->mezclar(Servicio::where('activo', true)->orderBy('id')->get())->first();
        $svc->agregarTrabajo($orden->fresh(), ['servicio_id' => $servicio->id, 'descripcion' => null]);
        foreach ($this->mezclar(Producto::where('stock', '>=', 8)->where('precio_publico', '>', 0)->where('precio_publico', '<', 150000)->orderBy('id')->get())->take(mt_rand(1, 2)) as $p) {
            $svc->agregarRepuesto($orden->fresh(), $p, mt_rand(1, 2));
        }
        $abono = round($orden->fresh()->total * 0.4, -3);
        if ($abono > 0 && mt_rand(1, 2) === 1) {
            $svc->registrarPago($orden->fresh()->load('pagos'), $abono, 'efectivo', 'Abono al aprobar');
        }
        $svc->cambiarEstado($orden->fresh(), 'en_reparacion');
    }

    private function gasto(string $concepto, float $monto, string $metodo, string $descripcion, string $tercero): void
    {
        app(CajaService::class)->registrar('egreso', ConceptoCaja::where('nombre', $concepto)->firstOrFail(), $monto, $metodo, null, $tercero, $descripcion);
    }

    private function compra(Proveedor $proveedor, string $forma, array $lineas): Compra
    {
        $compra = Compra::create(['numero' => Consecutivo::siguiente('compra'), 'proveedor_id' => $proveedor->id,
            'factura_proveedor' => 'FV-'.mt_rand(1000, 9999), 'fecha' => now()->toDateString(), 'forma_pago' => $forma,
            'metodo' => 'transferencia', 'iva_pct' => 19, 'user_id' => auth()->id()]);
        foreach ($lineas as $codigo => [$cant, $costo]) {
            $p = Producto::where('codigo', $codigo)->firstOrFail();
            $compra->items()->create(['producto_id' => $p->id, 'codigo' => $p->codigo, 'descripcion' => $p->descripcion,
                'cantidad' => $cant, 'costo_unitario' => $costo, 'total' => $cant * $costo]);
        }

        return app(CompraService::class)->recibir($compra);
    }

    /** Mezcla determinista (Fisher-Yates con mt_rand): con la semilla fija la demo sale siempre igual. */
    private function mezclar(Collection $c): Collection
    {
        $a = $c->values()->all();
        for ($i = count($a) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$a[$i], $a[$j]] = [$a[$j], $a[$i]];
        }

        return collect($a);
    }
}
