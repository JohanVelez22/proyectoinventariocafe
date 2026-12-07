<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Maquina;
use App\Models\MovimientoInventario;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Services\OrdenServicioService;
use App\Services\VentaService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Dos personas trabajando sobre el mismo documento al mismo tiempo: la segunda llega con la versión que leyó
 * antes de que la primera guardara. Cada operación vuelve a revisar el saldo o el estado con el registro
 * bloqueado, así que nada se cobra de más ni devuelve stock dos veces.
 * (La prueba real con procesos simultáneos contra MySQL se hizo aparte; aquí se fija el comportamiento.)
 */
class ConcurrenciaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('rol', 'admin')->first());
    }

    private function venta(): Venta
    {
        $p = Producto::where('codigo', '524769')->first();

        return app(VentaService::class)->crear(Cliente::first(), [['producto_id' => $p->id, 'cantidad' => 2]]);
    }

    public function test_dos_abonos_por_todo_el_saldo_solo_aceptan_uno(): void
    {
        $id = $this->venta()->id;
        $primera = Venta::with('pagos')->find($id);
        $segunda = Venta::with('pagos')->find($id); // la leyó antes del primer pago
        $saldo = $primera->saldo;

        app(VentaService::class)->registrarPago($primera, $saldo, 'efectivo');
        try {
            app(VentaService::class)->registrarPago($segunda, $saldo, 'efectivo');
            $this->fail('El segundo abono debió rechazarse');
        } catch (ValidationException) {
        }

        $this->assertEquals($saldo, (float) Venta::find($id)->pagado);
    }

    public function test_anular_dos_veces_devuelve_el_stock_una_sola_vez(): void
    {
        $p = Producto::where('codigo', '524769')->first();
        $antes = (float) $p->stock;
        $id = $this->venta()->id;
        $primera = Venta::find($id);
        $segunda = Venta::find($id);

        app(VentaService::class)->anular($primera, 'Prueba');
        app(VentaService::class)->anular($segunda, 'Prueba');

        $this->assertEquals($antes, (float) $p->fresh()->stock);
        $this->assertSame(1, MovimientoInventario::where('tipo', 'devolucion_venta')->where('referencia_id', $id)->count());
    }

    public function test_orden_abonos_cancelacion_y_repuestos_con_datos_viejos(): void
    {
        $svc = app(OrdenServicioService::class);
        $p = Producto::where('codigo', '516528')->first();
        $antes = (float) $p->stock;
        $maquina = Maquina::create(['cliente_id' => Cliente::first()->id, 'tipo' => 'espresso', 'marca' => 'Faema']);
        $orden = $svc->crear($maquina, ['tipo' => 'correctivo', 'fecha_ingreso' => now()->toDateString(), 'falla_reportada' => 'Gotea']);
        $r = $svc->agregarRepuesto($orden, $p, 2);

        // Retirar el mismo repuesto dos veces (dos pestañas)
        $svc->quitarRepuesto(OrdenServicio::find($orden->id), $r);
        $svc->quitarRepuesto(OrdenServicio::find($orden->id), $r);
        $this->assertEquals($antes, (float) $p->fresh()->stock);

        // Abono por todo el saldo desde dos pantallas
        $svc->agregarRepuesto($orden->fresh(), $p, 1);
        $a = OrdenServicio::with('pagos')->find($orden->id);
        $b = OrdenServicio::with('pagos')->find($orden->id);
        $svc->registrarPago($a, $a->saldo, 'efectivo');
        $this->expectException(ValidationException::class);
        $svc->registrarPago($b, $a->saldo, 'efectivo');
    }

    public function test_cancelar_una_orden_ya_cancelada_no_devuelve_otra_vez(): void
    {
        $svc = app(OrdenServicioService::class);
        $p = Producto::where('codigo', '516528')->first();
        $antes = (float) $p->stock;
        $maquina = Maquina::create(['cliente_id' => Cliente::first()->id, 'tipo' => 'espresso', 'marca' => 'Faema']);
        $orden = $svc->crear($maquina, ['tipo' => 'correctivo', 'fecha_ingreso' => now()->toDateString(), 'falla_reportada' => 'Gotea']);
        $svc->agregarRepuesto($orden, $p, 2);
        $vieja = OrdenServicio::with('repuestos')->find($orden->id); // abierta, con sus repuestos

        $svc->cambiarEstado(OrdenServicio::find($orden->id), 'cancelada');
        try {
            $svc->cambiarEstado($vieja, 'cancelada');
            $this->fail('La segunda cancelación debió rechazarse');
        } catch (ValidationException) {
        }

        $this->assertEquals($antes, (float) $p->fresh()->stock);
    }
}
