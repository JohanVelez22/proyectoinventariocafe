<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Importacion;
use App\Models\ListaPrecio;
use App\Models\Maquina;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Servicio;
use App\Models\User;
use App\Models\Venta;
use App\Services\ImportacionService;
use App\Services\OrdenServicioService;
use App\Services\PrecioService;
use App\Services\VentaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FlujosNegocioTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('rol', 'admin')->first();
        $this->actingAs($this->admin);
    }

    public function test_la_factura_8724_queda_cargada_completa(): void
    {
        $imp = Importacion::where('factura_proveedor', '8724')->with('items')->first();

        $this->assertSame('recibida', $imp->estado);
        $this->assertCount(263, $imp->items);
        // La factura redondea cada línea a 2 decimales (suma impresa 4.435,05); cantidad × precio exacto da 4.434,84
        $this->assertEqualsWithDelta(4435.05, $imp->items->sum(fn ($i) => $i->cantidad * $i->precio_moneda), 0.25);
        $this->assertEquals(2451, Producto::sum('stock'));
        // Todo el flete (1.150 € × 3.800) quedó dentro del costo del inventario
        $base = $imp->items->sum(fn ($i) => $i->cantidad * $i->precio_moneda) * 3800 * 1.1 * 1.19;
        $this->assertEqualsWithDelta($base + 1150 * 3800, Producto::selectRaw('SUM(stock * costo_promedio) v')->value('v'), 500);
    }

    public function test_precios_por_lista_respetan_orden_y_piso(): void
    {
        $p = Producto::where('codigo', '400615')->first();
        $listas = ListaPrecio::orderBy('orden')->get();
        $precios = $listas->map(fn ($l) => $p->precioPara($l))->all();

        // público ≥ cliente ≥ técnico ≥ distribuidor, y ninguno bajo el costo + margen mínimo
        $this->assertSame($precios, collect($precios)->sortDesc()->values()->all());
        foreach ($listas as $i => $l) {
            $this->assertGreaterThanOrEqual($p->costo_promedio * (1 + $l->margen_minimo_pct / 100), $precios[$i]);
        }
    }

    public function test_precio_manual_por_lista_manda(): void
    {
        $p = Producto::where('codigo', '400615')->first();
        $tecnico = ListaPrecio::where('codigo', 'TECNICO')->first();
        $p->precios()->create(['lista_precio_id' => $tecnico->id, 'precio' => 199900]);

        $this->assertEquals(199900, $p->fresh()->precioPara($tecnico));
    }

    public function test_venta_descuenta_stock_usa_lista_del_cliente_y_se_anula(): void
    {
        $cliente = Cliente::create(['tipo' => 'tecnico', 'nombre' => 'Técnico prueba', 'lista_precio_id' => ListaPrecio::where('codigo', 'TECNICO')->value('id')]);
        $p = Producto::where('codigo', '524769')->first(); // 70 juntas
        $esperado = app(PrecioService::class)->precio($p, $cliente->listaPrecio);

        $venta = app(VentaService::class)->crear($cliente, [['producto_id' => $p->id, 'cantidad' => 10]], 0, ['monto' => 5000, 'metodo' => 'efectivo']);

        $this->assertEquals(60, $p->fresh()->stock);
        $this->assertEquals($esperado * 10, $venta->total);
        $this->assertEquals($venta->total - 5000, $venta->saldo);
        $this->assertSame('V-000001', $venta->numero);

        app(VentaService::class)->anular($venta->load('items.producto'), 'Prueba');
        $this->assertEquals(70, $p->fresh()->stock);
        $this->assertSame('anulada', $venta->fresh()->estado);
    }

    public function test_no_se_vende_mas_de_lo_que_hay(): void
    {
        $cliente = Cliente::first();
        $p = Producto::where('codigo', '729401/B')->first(); // 1 molino

        $this->expectException(ValidationException::class);
        app(VentaService::class)->crear($cliente, [['producto_id' => $p->id, 'cantidad' => 2]]);
    }

    public function test_ciclo_completo_de_orden_de_servicio(): void
    {
        $cliente = Cliente::first();
        $maquina = Maquina::create(['cliente_id' => $cliente->id, 'tipo' => 'espresso', 'marca' => 'La Cimbali', 'modelo' => 'M39']);
        $svc = app(OrdenServicioService::class);
        $resistencia = Producto::where('codigo', '400615')->first(); // stock 2
        $preventivo = Servicio::where('dias_proximo_mantenimiento', 90)->first();

        $orden = $svc->crear($maquina, ['tipo' => 'correctivo', 'fecha_ingreso' => now()->toDateString(), 'falla_reportada' => 'No calienta']);
        $this->assertSame('OS-000001', $orden->numero);
        $this->assertSame(8, strlen($orden->codigo_consulta));

        $svc->agregarTrabajo($orden, ['servicio_id' => $preventivo->id, 'descripcion' => null]);
        $rep = $svc->agregarRepuesto($orden, $resistencia, 1);
        $this->assertEquals(1, $resistencia->fresh()->stock);
        $this->assertEquals($preventivo->tarifa + $rep->total, $orden->fresh()->total);

        $svc->quitarRepuesto($orden, $rep);
        $this->assertEquals(2, $resistencia->fresh()->stock);
        $svc->agregarRepuesto($orden, $resistencia, 1);

        $svc->registrarPago($orden->fresh(), 50000, 'efectivo');
        $svc->cambiarEstado($orden->fresh(), 'lista');
        $svc->cambiarEstado($orden->fresh(), 'entregada');

        $orden->refresh();
        $this->assertSame('entregada', $orden->estado);
        $this->assertTrue($orden->en_garantia);
        $this->assertEquals(now()->addDays(90)->toDateString(), $maquina->fresh()->proximo_mantenimiento->toDateString());
        $this->assertGreaterThanOrEqual(7, $orden->eventos()->count());

        // Cerrada: ya no admite repuestos
        $this->expectException(ValidationException::class);
        $svc->agregarRepuesto($orden, $resistencia, 1);
    }

    public function test_reingreso_en_garantia_queda_vinculado(): void
    {
        $maquina = Maquina::create(['cliente_id' => Cliente::first()->id, 'tipo' => 'molino', 'marca' => 'Fiorenzato']);
        $svc = app(OrdenServicioService::class);
        $o1 = $svc->crear($maquina, ['tipo' => 'correctivo', 'fecha_ingreso' => now()->toDateString(), 'falla_reportada' => 'Ruido']);
        $svc->cambiarEstado($o1, 'entregada');

        $o2 = $svc->crear($maquina, ['tipo' => 'garantia', 'fecha_ingreso' => now()->toDateString(), 'falla_reportada' => 'Mismo ruido']);
        $this->assertEquals($o1->id, $o2->orden_garantia_de_id);
    }

    public function test_cancelar_orden_devuelve_repuestos(): void
    {
        $maquina = Maquina::create(['cliente_id' => Cliente::first()->id, 'tipo' => 'espresso', 'marca' => 'Faema']);
        $svc = app(OrdenServicioService::class);
        $p = Producto::where('codigo', '516528')->first();
        $antes = $p->stock;
        $o = $svc->crear($maquina, ['tipo' => 'correctivo', 'fecha_ingreso' => now()->toDateString(), 'falla_reportada' => 'Gotea']);
        $svc->agregarRepuesto($o, $p, 3);
        $svc->cambiarEstado($o->fresh(), 'cancelada');

        $this->assertEquals($antes, $p->fresh()->stock);
        $this->assertEquals(0, $o->fresh()->total);
    }

    public function test_recibir_importacion_actualiza_costo_promedio_ponderado(): void
    {
        $p = Producto::where('codigo', '300000')->first(); // 1 unidad
        $costoAntes = $p->costo_promedio;
        $imp = Importacion::create(['numero' => 'IMP-T', 'proveedor_id' => Proveedor::first()->id, 'fecha' => now(), 'moneda' => 'EUR',
            'trm' => 3800, 'arancel_pct' => 10, 'iva_pct' => 19, 'metodo_flete' => 'tarifa_gramo', 'tarifa_gramo' => 59]);
        $imp->items()->create(['codigo' => '300000', 'descripcion' => 'x', 'cantidad' => 1, 'precio_moneda' => 0.36, 'peso_g' => 50,
            'factor_ganancia' => 1.4, 'factor_gastos' => 1.3]);
        $imp->items()->create(['codigo' => 'NUEVO-1', 'descripcion' => 'Repuesto nuevo', 'cantidad' => 5, 'precio_moneda' => 2]);

        app(ImportacionService::class)->recibir($imp);

        $p->refresh();
        $this->assertEquals(2, $p->stock);
        $this->assertEqualsWithDelta(($costoAntes + 4740.71) / 2, $p->costo_promedio, 0.02);
        $this->assertEquals(8700, $p->precio_publico); // 8.628,10 redondeado a la centena superior
        $this->assertEquals(5, Producto::where('codigo', 'NUEVO-1')->value('stock'));
    }

    public function test_todas_las_pantallas_cargan(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs($this->admin);
        $orden = OrdenServicio::first();
        $venta = Venta::first();
        $imp = Importacion::first();
        $p = Producto::first();
        $c = Cliente::first();
        $m = Maquina::first();

        foreach ([
            '/', '/productos', "/productos/{$p->id}", '/productos/crear', "/productos/{$p->id}/editar", '/inventario/exportar',
            '/ventas', '/ventas/create', "/ventas/{$venta->id}", "/ventas/{$venta->id}/imprimir",
            '/ordenes', '/ordenes/create', "/ordenes/{$orden->id}", "/ordenes/{$orden->id}/edit", "/ordenes/{$orden->id}/imprimir",
            '/maquinas', '/maquinas/create', "/maquinas/{$m->id}", "/maquinas/{$m->id}/edit",
            '/clientes', '/clientes/create', "/clientes/{$c->id}", "/clientes/{$c->id}/edit",
            '/importaciones', '/importaciones/create', "/importaciones/{$imp->id}", "/importaciones/{$imp->id}/exportar",
            '/proveedores', '/proveedores/create', '/tecnicos', '/tecnicos/create', '/servicios', '/servicios/create',
            '/reportes', '/configuracion', '/usuarios', '/usuarios/create', '/consulta',
            '/buscar/productos?q=junta&lista=1',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_roles_restringen_acceso(): void
    {
        $tec = User::create(['name' => 'Tec', 'email' => 'tec@x.test', 'password' => 'secreto123', 'rol' => 'tecnico']);
        $this->actingAs($tec);

        $this->get('/ordenes')->assertOk();
        $this->get('/productos')->assertOk();
        $this->get('/ventas')->assertForbidden();
        $this->get('/importaciones')->assertForbidden();
        $this->get('/configuracion')->assertForbidden();

        auth()->logout();
        $this->get('/productos')->assertRedirect('/login');
    }

    public function test_consulta_publica_por_codigo(): void
    {
        $maquina = Maquina::create(['cliente_id' => Cliente::first()->id, 'tipo' => 'espresso', 'marca' => 'Astoria']);
        $o = app(OrdenServicioService::class)->crear($maquina, ['tipo' => 'correctivo', 'fecha_ingreso' => now()->toDateString(), 'falla_reportada' => 'x']);
        auth()->logout();

        $this->post('/consulta', ['codigo' => strtolower($o->codigo_consulta)])->assertOk()->assertSee($o->numero);
        $this->post('/consulta', ['codigo' => 'NOEXISTE'])->assertOk()->assertSee('No encontramos');
    }
}
