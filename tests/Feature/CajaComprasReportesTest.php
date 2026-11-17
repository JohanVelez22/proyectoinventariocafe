<?php

namespace Tests\Feature;

use App\Models\CierreCaja;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\ConceptoCaja;
use App\Models\MovimientoCaja;
use App\Models\MovimientoInventario;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\Venta;
use App\Services\CajaService;
use App\Services\CompraService;
use App\Services\ReporteFinancieroService;
use App\Services\VentaService;
use App\Support\Consecutivo;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CajaComprasReportesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->admin = User::where('rol', 'admin')->first();
        $this->actingAs($this->admin);
    }

    // ─── Invariantes sobre las 6 semanas de datos demo ──────────────────────

    public function test_cada_pago_tiene_exactamente_un_ingreso_en_caja(): void
    {
        foreach (Pago::with('movimientoCaja')->get() as $pago) {
            $mov = $pago->movimientoCaja;
            $this->assertNotNull($mov, "El pago {$pago->id} no entró a caja");
            $this->assertEquals($pago->monto, $mov->monto);
            $this->assertSame($pago->metodo, $mov->metodo);
            $this->assertSame($pago->anulado, $mov->anulado, 'Pago y movimiento deben estar en el mismo estado');
        }
        $ingresosPorPagos = MovimientoCaja::vigentes()->whereIn('concepto_caja_id', ConceptoCaja::whereIn('clave', ['venta', 'taller'])->pluck('id'))->sum('monto');
        $this->assertEqualsWithDelta(Pago::where('anulado', false)->sum('monto'), $ingresosPorPagos, 0.01);
    }

    public function test_cada_cierre_cuadra_con_sus_movimientos(): void
    {
        $this->assertGreaterThan(20, CierreCaja::count());
        foreach (CierreCaja::all() as $c) {
            $movs = MovimientoCaja::vigentes()->whereDate('fecha', $c->fecha)->get();
            $efectivo = $movs->where('metodo', 'efectivo');
            $esperado = $c->base_inicial + $efectivo->where('tipo', 'ingreso')->sum('monto') - $efectivo->where('tipo', 'egreso')->sum('monto');
            $this->assertEqualsWithDelta($esperado, $c->efectivo_esperado, 0.01, "Esperado del {$c->fecha->format('d/m')}");
            $this->assertEqualsWithDelta($c->efectivo_contado - $c->efectivo_esperado, $c->diferencia, 0.01);
            $this->assertEqualsWithDelta($movs->where('tipo', 'ingreso')->sum('monto'), $c->ingresos, 0.01);
            $this->assertEqualsWithDelta($movs->where('tipo', 'egreso')->sum('monto'), $c->egresos, 0.01);
            if (abs($c->diferencia) >= 1) {
                $this->assertNotEmpty($c->observaciones, 'Toda diferencia de arqueo debe estar explicada');
            }
        }
        // La base de cada día es lo que se dejó el día anterior
        $cierres = CierreCaja::orderBy('fecha')->get()->values();
        for ($i = 1; $i < $cierres->count(); $i++) {
            $this->assertEquals($cierres[$i - 1]->base_siguiente, $cierres[$i]->base_inicial);
        }
    }

    public function test_el_acumulado_cuadra_con_sus_componentes(): void
    {
        $desde = now()->subDays(60)->toDateString();
        $hasta = now()->toDateString();
        $a = app(ReporteFinancieroService::class)->acumulado($desde, $hasta);

        $ventas = Venta::where('estado', 'activa')->get();
        $this->assertEqualsWithDelta($ventas->sum('total'), $a['ventas']['total'], 0.01);
        $this->assertEqualsWithDelta($ventas->sum('total') - $ventas->sum('costo_total'), $a['ventas']['utilidad'], 0.01);

        $ordenes = OrdenServicio::where('estado', 'entregada')->get();
        $this->assertEqualsWithDelta($ordenes->sum('total'), $a['taller']['total'], 0.01);
        $this->assertEqualsWithDelta($a['ventas']['utilidad'] + $a['taller']['utilidad'], $a['utilidad_bruta'], 0.01);

        $gastos = MovimientoCaja::vigentes()->where('tipo', 'egreso')->whereHas('concepto', fn ($q) => $q->where('es_gasto', true))->sum('monto');
        $this->assertEqualsWithDelta($gastos, $a['gastos'], 0.01);
        $this->assertEqualsWithDelta($a['utilidad_bruta'] - $gastos, $a['resultado'], 0.01);
        // La compra de mercancía no es gasto: es inventario
        $this->assertFalse(collect($a['caja']['egresos_concepto'])->firstWhere('concepto', 'Compra de mercancía')['gasto']);
        // La serie suma lo mismo que los totales
        $this->assertEqualsWithDelta($a['ventas']['total'], array_sum(array_column($a['serie'], 'ventas')), 0.01);
        $this->assertEqualsWithDelta($a['caja']['egresos'], array_sum(array_column($a['serie'], 'egresos')), 0.01);
    }

    // ─── Caja y cierre ────────────────────────────────────────────────────

    public function test_egreso_manual_y_su_anulacion(): void
    {
        $concepto = ConceptoCaja::where('nombre', 'Papelería y aseo')->first();
        $this->post('/caja', ['tipo' => 'egreso', 'concepto_caja_id' => $concepto->id, 'monto' => '25000', 'metodo' => 'efectivo', 'descripcion' => 'Resmas'])
            ->assertSessionHasNoErrors();
        $mov = MovimientoCaja::latest('id')->first();
        $this->assertEquals(25000, $mov->monto);

        // Un concepto del sistema no se registra a mano
        $this->post('/caja', ['tipo' => 'ingreso', 'concepto_caja_id' => ConceptoCaja::porClave('venta')->id, 'monto' => '1000', 'metodo' => 'efectivo', 'descripcion' => 'x'])
            ->assertStatus(422);

        $vendedor = User::where('rol', 'vendedor')->first();
        $this->actingAs($vendedor)->post("/caja/{$mov->id}/anular", ['motivo' => 'x'])->assertForbidden();
        $this->actingAs($this->admin)->post("/caja/{$mov->id}/anular", ['motivo' => 'Error de digitación'])->assertSessionHasNoErrors();
        $this->assertTrue($mov->fresh()->anulado);
    }

    public function test_cierre_exige_explicar_diferencias_y_bloquea_el_dia(): void
    {
        $caja = app(CajaService::class);
        $hoy = now()->toDateString();
        $r = $caja->resumen($hoy);

        try {
            $caja->cerrar($hoy, $r['base_inicial'], $r['efectivo_esperado'] - 5000, 0);
            $this->fail('Debió exigir observaciones por la diferencia');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('observaciones', $e->errors());
        }
        $cierre = $caja->cerrar($hoy, $r['base_inicial'], $r['efectivo_esperado'] - 5000, 0, 'Faltante');
        $this->assertEquals(-5000, $cierre->diferencia);

        // Día cerrado: no entra ningún pago
        $venta = app(VentaService::class)->crear(Cliente::first(), [['producto_id' => Producto::where('stock', '>', 5)->first()->id, 'cantidad' => 1]]);
        try {
            app(VentaService::class)->registrarPago($venta, 1000, 'efectivo');
            $this->fail('Debió bloquear el pago con la caja cerrada');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('caja', $e->errors());
        }

        // Reabierto: sí entra
        $caja->reabrir($cierre);
        app(VentaService::class)->registrarPago($venta->fresh('pagos'), 1000, 'efectivo');
        $this->assertEquals(1000, $venta->fresh('pagos')->pagado);
    }

    public function test_no_se_anula_un_pago_de_un_dia_cerrado(): void
    {
        $pago = Pago::where('anulado', false)->whereDate('fecha', '<', now()->toDateString())->first();
        $this->assertTrue(app(CajaService::class)->diaCerrado($pago->fecha->toDateString()));
        $this->post("/pagos/{$pago->id}/anular", ['motivo' => 'x'])->assertSessionHasErrors('caja');
        $this->assertFalse($pago->fresh()->anulado);
    }

    // ─── Compras ──────────────────────────────────────────────────────────

    public function test_compra_de_contado_entra_al_inventario_y_sale_de_caja(): void
    {
        $p = Producto::where('codigo', '400813')->first();
        $antes = $p->stock;
        $valorAntes = $p->stock * $p->costo_promedio;
        $compra = $this->nuevaCompra('contado', [[$p, 10, 1000]]);
        app(CompraService::class)->recibir($compra);

        $p->refresh();
        $this->assertEquals($antes + 10, $p->stock);
        // Con "IVA como costo" el costo de inventario es 1000 × 1,19
        $this->assertEqualsWithDelta(($valorAntes + 10 * 1190) / ($antes + 10), $p->costo_promedio, 0.01);
        $this->assertEquals(1190, $p->ultimo_costo);
        $this->assertSame('entrada_compra', MovimientoInventario::where('producto_id', $p->id)->latest('id')->value('tipo'));

        $compra->refresh()->load('pagos');
        $this->assertEquals(11900, $compra->total);
        $this->assertEquals(11900, $compra->pagado);
        $this->assertEquals(0, $compra->saldo);
    }

    public function test_compra_a_credito_pagos_y_anulacion(): void
    {
        $p = Producto::where('codigo', '524769')->first();
        $antes = $p->stock;
        $compra = $this->nuevaCompra('credito', [[$p, 20, 500]]);
        $svc = app(CompraService::class);
        $svc->recibir($compra);
        $compra->refresh()->load('pagos');
        $this->assertEquals(11900, $compra->saldo);
        $this->assertCount(0, $compra->pagos);

        $svc->pagar($compra, 5000, 'transferencia');
        $this->assertEquals(6900, $compra->fresh('pagos')->saldo);
        $this->expectException(ValidationException::class);
        try {
            $svc->pagar($compra->fresh('pagos'), 7000, 'efectivo'); // más que el saldo
        } finally {
            $svc->anular($compra->fresh(), 'Proveedor equivocado');
            $this->assertEquals($antes, $p->fresh()->stock);
            $this->assertTrue($compra->pagos()->get()->every->anulado);
            $this->assertSame('anulada', $compra->fresh()->estado);
        }
    }

    public function test_compra_crea_producto_nuevo_con_precio_publico(): void
    {
        $compra = Compra::create(['numero' => Consecutivo::siguiente('compra'), 'proveedor_id' => Proveedor::first()->id, 'fecha' => now(),
            'forma_pago' => 'credito', 'metodo' => 'efectivo', 'iva_pct' => 0]);
        $compra->items()->create(['codigo' => 'NAC-001', 'descripcion' => 'Manguera trenzada 3/8', 'cantidad' => 5, 'costo_unitario' => 10000, 'total' => 50000]);
        app(CompraService::class)->recibir($compra);
        $nuevo = Producto::where('codigo', 'NAC-001')->first();
        $this->assertEquals(5, $nuevo->stock);
        $this->assertEquals(18200, $nuevo->precio_publico); // 10.000 × 1,4 × 1,3 = 18.200
    }

    // ─── Pantallas, exportaciones y permisos ──────────────────────────────

    public function test_pantallas_y_exportaciones_nuevas(): void
    {
        $compra = Compra::first();
        foreach (['/caja', '/caja/cierre', '/caja/cierres', '/compras', '/compras/create', "/compras/{$compra->id}",
            '/reportes', '/reportes?agrupar=mes', '/reportes/diario', '/reportes/diario?fecha='.now()->subDays(3)->toDateString()] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (array_keys(ReporteFinancieroService::OPERACIONES) as $tipo) {
            $this->get("/reportes/operaciones?tipo={$tipo}&desde=".now()->subDays(60)->toDateString())->assertOk();
            $this->get("/exportar/operaciones/excel?tipo={$tipo}")->assertOk()->assertDownload();
        }
        foreach (['caja', 'diario', 'acumulado'] as $c) {
            $this->get("/exportar/{$c}/excel")->assertOk()->assertDownload();
            $this->get("/exportar/{$c}/pdf")->assertOk()->assertDownload();
        }
    }

    public function test_tecnico_no_entra_a_caja_compras_ni_reportes_y_no_cancela(): void
    {
        $this->actingAs(User::where('rol', 'tecnico')->first());
        foreach (['/caja', '/compras', '/reportes', '/reportes/diario', '/exportar/caja/excel'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $orden = OrdenServicio::abiertas()->first();
        $this->post("/ordenes/{$orden->id}/estado", ['estado' => 'cancelada'])->assertForbidden();
    }

    private function nuevaCompra(string $forma, array $lineas): Compra
    {
        $compra = Compra::create(['numero' => Consecutivo::siguiente('compra'), 'proveedor_id' => Proveedor::first()->id, 'fecha' => now(),
            'forma_pago' => $forma, 'metodo' => 'efectivo', 'iva_pct' => 19]);
        foreach ($lineas as [$p, $cant, $costo]) {
            $compra->items()->create(['producto_id' => $p->id, 'codigo' => $p->codigo, 'descripcion' => $p->descripcion,
                'cantidad' => $cant, 'costo_unitario' => $costo, 'total' => $cant * $costo]);
        }

        return $compra;
    }
}
