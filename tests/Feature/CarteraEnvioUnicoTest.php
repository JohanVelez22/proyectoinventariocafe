<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\ConceptoCaja;
use App\Models\MovimientoCaja;
use App\Models\OrdenServicio;
use App\Models\User;
use App\Models\Venta;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarteraEnvioUnicoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->admin = User::where('rol', 'admin')->first();
    }

    public function test_cartera_cuadra_con_los_saldos_de_ventas_ordenes_y_compras(): void
    {
        $ventas = Venta::with('pagos')->where('estado', '!=', 'anulada')->get()->sum('saldo');
        $entregadas = OrdenServicio::with('pagos')->where('estado', 'entregada')->get()->sum('saldo');
        $enTaller = OrdenServicio::with('pagos')->whereNotIn('estado', ['entregada', 'cancelada'])->get()->sum('saldo');
        $compras = Compra::with('pagos')->where('estado', 'recibida')->get()->sum('saldo');
        $this->assertGreaterThan(0, $ventas + $entregadas, 'Los datos demo deben tener cartera');

        $r = $this->actingAs($this->admin)->get(route('cartera'))->assertOk()->assertSee('Por cobrar a clientes')->assertSee('Por pagar a proveedores');
        $t = $r->viewData('totales');
        $this->assertEqualsWithDelta($ventas + $entregadas, $t['cobrar'], 1);
        $this->assertEqualsWithDelta($enTaller, $t['taller'], 1);
        $this->assertEqualsWithDelta($compras, $t['pagar'], 1);
    }

    public function test_el_vendedor_ve_lo_que_se_cobra_pero_no_lo_que_se_debe_a_proveedores(): void
    {
        $vendedor = User::where('rol', 'vendedor')->first();
        $this->actingAs($vendedor)->get(route('cartera'))->assertOk()->assertSee('Por cobrar a clientes')->assertDontSee('Por pagar a proveedores');
        $tecnico = User::where('rol', 'tecnico')->first();
        $this->actingAs($tecnico)->get(route('cartera'))->assertForbidden();
    }

    public function test_el_mismo_formulario_enviado_dos_veces_se_procesa_una_sola_vez(): void
    {
        $this->actingAs($this->admin);
        $concepto = ConceptoCaja::where('nombre', 'Papelería y aseo')->first();
        $datos = ['tipo' => 'egreso', 'concepto_caja_id' => $concepto->id, 'monto' => '25000', 'metodo' => 'efectivo', 'descripcion' => 'Resmas', '_idem' => 'prueba-envio-unico-0001'];
        $antes = MovimientoCaja::count();

        $this->post('/caja', $datos)->assertSessionHasNoErrors();
        $this->post('/caja', $datos)->assertSessionHas('aviso');
        $this->assertSame($antes + 1, MovimientoCaja::count(), 'El doble clic no duplica el egreso');

        // Si el primer envío falla por validación, el mismo token se puede reenviar ya corregido
        $malo = ['monto' => '0', '_idem' => 'prueba-envio-unico-0002'] + $datos;
        $this->post('/caja', $malo)->assertSessionHasErrors();
        $this->post('/caja', ['_idem' => 'prueba-envio-unico-0002'] + $datos)->assertSessionHasNoErrors();
        $this->assertSame($antes + 2, MovimientoCaja::count());
    }
}
