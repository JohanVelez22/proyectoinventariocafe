<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Foto;
use App\Models\Importacion;
use App\Models\ListaPrecio;
use App\Models\Maquina;
use App\Models\MovimientoInventario;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Services\CosteoImportacion;
use App\Services\FotoService;
use App\Services\InventarioService;
use App\Services\PrecioService;
use App\Services\RespaldoService;
use App\Services\VentaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

/**
 * Invariantes de dinero e inventario. Si alguna de estas pruebas falla, hay un descuadre real.
 */
class AuditoriaMatematicaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('rol', 'admin')->first());
    }

    public function test_el_inventario_completo_de_la_factura_esta_cargado(): void
    {
        $factura = collect(json_decode(file_get_contents(database_path('data/factura_8724_nuova_ricambi.json')), true));
        $imp = Importacion::where('factura_proveedor', '8724')->with('items')->first();

        $this->assertCount(263, $factura);
        $this->assertSame(263, Producto::count());
        foreach ($factura as $l) {
            $item = $imp->items->firstWhere('codigo', $l['codigo']);
            $this->assertNotNull($item, "Falta la línea {$l['codigo']}");
            $this->assertEquals($l['cantidad'], $item->cantidad, "Cantidad de {$l['codigo']}");
            $this->assertEquals($l['precio_eur'], $item->precio_moneda, "Precio de {$l['codigo']}");
        }
        // Unidades recibidas = unidades de la factura
        $this->assertEquals(2451, $imp->items->sum('cantidad'));
    }

    public function test_el_kardex_cuadra_con_el_stock_de_cada_producto(): void
    {
        foreach (Producto::all() as $p) {
            $suma = (float) MovimientoInventario::where('producto_id', $p->id)->sum('cantidad');
            $ultimo = MovimientoInventario::where('producto_id', $p->id)->latest('id')->first();
            $this->assertEqualsWithDelta($p->stock, $suma, 0.001, "Kardex vs stock de {$p->codigo}");
            $this->assertEqualsWithDelta($p->stock, $ultimo->saldo, 0.001, "Saldo final del kardex de {$p->codigo}");
        }
    }

    public function test_el_costo_total_de_la_importacion_es_exacto(): void
    {
        $imp = Importacion::where('factura_proveedor', '8724')->with('items')->first();
        $calc = app(CosteoImportacion::class)->paraImportacion($imp);
        $mercancia = $imp->items->sum(fn ($i) => $i->cantidad * $i->precio_moneda);

        // costo puesto = mercancía × TRM × (1 + arancel) × (1 + IVA) + flete completo de la factura
        $esperado = $mercancia * 3800 * 1.10 * 1.19 + 1150 * 3800;
        $this->assertEqualsWithDelta($esperado, $calc['totales']['costo'], 0.01);
        // el flete prorrateado suma exactamente el flete de la factura: no se pierde ni se duplica un peso
        $this->assertEqualsWithDelta(1150 * 3800, $calc['totales']['flete'], 0.01);
    }

    public function test_las_35_referencias_del_excel_usan_sus_factores_y_precio_de_factura(): void
    {
        $excel = collect(json_decode(file_get_contents(database_path('data/excel_8724_hojas3y4.json')), true));
        $this->assertCount(35, $excel);
        $imp = Importacion::where('factura_proveedor', '8724')->with('items')->first();

        foreach ($excel as $x) {
            $item = $imp->items->firstWhere('codigo', $x['codigo']);
            $this->assertEquals($x['factor_ganancia'], $item->factor_ganancia, "Factor ganancia {$x['codigo']}");
            $this->assertEquals($x['factor_gastos'], $item->factor_gastos, "Factor gastos {$x['codigo']}");
            $this->assertEquals($x['posible_venta'], $item->precio_sugerido);
            $this->assertEquals($x['maximo'], $item->precio_maximo);
            // precio público = costo puesto × ganancia × gastos, redondeado a la centena
            $esperado = PrecioService::redondear($item->costo_unitario * $item->factor_ganancia * $item->factor_gastos);
            $this->assertEqualsWithDelta($esperado, Producto::where('codigo', $x['codigo'])->value('precio_publico'), 100);
        }
        // Errores de digitación del Excel: el sistema usa el precio real de la factura
        $this->assertEquals(0.045, $imp->items->firstWhere('codigo', '401390')->precio_moneda);
        $this->assertEquals(0.9, $imp->items->firstWhere('codigo', '502140')->precio_moneda);
    }

    public function test_productos_sin_ventas_tienen_costo_promedio_igual_al_costo_de_importacion(): void
    {
        $imp = Importacion::where('factura_proveedor', '8724')->with('items.producto')->first();
        foreach ($imp->items as $item) {
            if ($item->producto->movimientos()->count() === 1) {
                $this->assertEqualsWithDelta($item->costo_unitario, $item->producto->costo_promedio, 0.01, $item->codigo);
            }
        }
    }

    public function test_costo_promedio_ponderado_exacto(): void
    {
        $p = Producto::create(['codigo' => 'PRUEBA-1', 'descripcion' => 'Prueba']);
        $inv = app(InventarioService::class);
        $inv->entrada($p, 10, 1000, 'ajuste_entrada');
        $inv->entrada($p, 30, 2000, 'ajuste_entrada');
        $this->assertEquals(1750, $p->fresh()->costo_promedio); // (10×1000 + 30×2000) / 40
        $inv->salida($p->fresh(), 15, 'ajuste_salida');
        $inv->entrada($p->fresh(), 5, 3500, 'ajuste_entrada');
        $this->assertEquals(2041.67, $p->fresh()->costo_promedio); // (25×1750 + 5×3500) / 30 = 2041,666…
        $this->assertEquals(30, $p->fresh()->stock);
    }

    public function test_ventas_y_ordenes_cuadran_al_peso(): void
    {
        $cliente = Cliente::where('documento', '900111222-3')->first();
        $p1 = Producto::where('codigo', '524769')->first();
        $p2 = Producto::where('codigo', '400813')->first();
        $v = app(VentaService::class)->crear($cliente, [
            ['producto_id' => $p1->id, 'cantidad' => 7],
            ['producto_id' => $p2->id, 'cantidad' => 3],
        ], 1234, ['monto' => 5000, 'metodo' => 'efectivo']);

        foreach (Venta::with('items', 'pagos')->get() as $venta) {
            $this->assertEqualsWithDelta($venta->items->sum('total'), $venta->subtotal, 0.001, $venta->numero);
            $this->assertEqualsWithDelta($venta->subtotal - $venta->descuento, $venta->total, 0.001);
            $this->assertEqualsWithDelta($venta->items->sum(fn ($i) => $i->cantidad * $i->costo_unitario), $venta->costo_total, 0.01);
            $this->assertEqualsWithDelta($venta->total, $venta->pagado + $venta->saldo, 0.001);
        }
        $this->assertEqualsWithDelta($v->total - 5000, $v->saldo, 0.001);

        foreach (OrdenServicio::with('trabajos', 'repuestos', 'pagos')->get() as $o) {
            $this->assertEqualsWithDelta($o->trabajos->sum('total'), $o->total_mano_obra, 0.001);
            $this->assertEqualsWithDelta($o->repuestos->sum('total'), $o->total_repuestos, 0.001);
            $this->assertEqualsWithDelta($o->total_mano_obra + $o->total_repuestos - $o->descuento, $o->total, 0.001);
            $this->assertEqualsWithDelta($o->total, $o->pagado + $o->saldo, 0.001);
        }
    }

    public function test_ningun_precio_de_lista_queda_bajo_el_piso(): void
    {
        $precios = app(PrecioService::class);
        $listas = ListaPrecio::all();
        foreach (Producto::with('precios')->get() as $p) {
            foreach ($listas as $l) {
                $piso = $p->costo_promedio * (1 + $l->margen_minimo_pct / 100);
                $this->assertGreaterThanOrEqual(floor($piso), $precios->precio($p, $l), "{$p->codigo} en {$l->codigo}");
            }
        }
    }

    public function test_fotos_se_optimizan_se_sirven_y_se_borran(): void
    {
        $orden = OrdenServicio::first();
        $this->post("/fotos/orden/{$orden->id}", [
            'fotos' => [UploadedFile::fake()->image('caldera.jpg', 3000, 2000), UploadedFile::fake()->image('grupo.png', 800, 600)],
            'etapa' => 'antes', 'descripcion' => 'Caldera con sarro',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $fotos = $orden->fotos()->get();
        $this->assertCount(2, $fotos);
        $grande = $fotos->firstWhere('nombre_original', 'caldera.jpg');
        $this->assertSame(1600, $grande->ancho);          // reducida a máximo 1600 px
        $this->assertSame('antes', $grande->etapa);
        $this->get($grande->url)->assertOk();
        $this->get($grande->miniatura)->assertOk();
        $this->assertStringContainsString('foto(s) agregada(s)', $orden->eventos()->first()->detalle);

        $ruta = app(FotoService::class)->rutaArchivo($grande);
        $this->delete("/fotos/{$grande->id}")->assertRedirect();
        $this->assertFileDoesNotExist($ruta);
        $this->assertSame(1, Foto::count());

        // Un archivo que no es imagen se rechaza
        $this->post("/fotos/orden/{$orden->id}", ['fotos' => [UploadedFile::fake()->create('virus.php', 10, 'application/x-php')]])
            ->assertSessionHasErrors('fotos.0');
        app(FotoService::class)->eliminar(Foto::first());
    }

    public function test_respaldo_zip_incluye_base_fotos_y_manifiesto(): void
    {
        $maquina = Maquina::first();
        $this->post("/fotos/maquina/{$maquina->id}", ['fotos' => [UploadedFile::fake()->image('m.jpg', 400, 300)]]);
        $servicio = app(RespaldoService::class);
        $nombre = $servicio->crear('prueba');

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($servicio->ruta($nombre)));
        $entradas = collect(range(0, $zip->numFiles - 1))->map(fn ($i) => $zip->getNameIndex($i));
        $zip->close();
        $this->assertTrue($entradas->contains('manifiesto.json'));
        $this->assertTrue($entradas->contains(fn ($e) => str_starts_with($e, 'database.')));
        $this->assertTrue($entradas->contains(fn ($e) => str_starts_with($e, 'fotos/') && str_ends_with($e, '.jpg')));
        $this->assertSame(263, $servicio->leerManifiesto($servicio->ruta($nombre))['conteos']['productos']);

        File::delete($servicio->ruta($nombre));
        Foto::all()->each(fn ($f) => app(FotoService::class)->eliminar($f));
    }

    public function test_tecnico_no_puede_cambiar_fotos_de_productos(): void
    {
        $tec = User::where('rol', 'tecnico')->first();
        $this->actingAs($tec);
        $this->post('/fotos/producto/'.Producto::first()->id, ['fotos' => [UploadedFile::fake()->image('x.jpg')]])->assertForbidden();
    }

    public function test_buscador_global_respeta_el_rol(): void
    {
        $admin = $this->getJson('/buscar?q=admin')->assertOk()->json();
        $this->assertContains('Usuarios', array_column($admin, 'grupo'));

        $this->actingAs(User::where('rol', 'tecnico')->first());
        $tec = $this->getJson('/buscar?q=a')->json();
        foreach (['Usuarios', 'Técnicos', 'Proveedores', 'Importaciones', 'Ventas', 'Tarifas de servicio'] as $prohibido) {
            $this->assertNotContains($prohibido, array_column($tec, 'grupo'), "El técnico no debe ver $prohibido");
        }
    }

    public function test_notificaciones_segun_rol(): void
    {
        $avisos = collect($this->getJson('/notificaciones')->assertOk()->json());
        $this->assertTrue($avisos->contains(fn ($a) => str_contains($a['titulo'], 'respaldo')), 'El admin ve el aviso de respaldo');
        $this->assertTrue($avisos->contains(fn ($a) => str_contains($a['titulo'], 'agotado')), 'Hay un repuesto agotado por la venta demo');

        $this->actingAs(User::where('rol', 'tecnico')->first());
        $tec = collect($this->getJson('/notificaciones')->json());
        $this->assertFalse($tec->contains(fn ($a) => str_contains($a['titulo'], 'respaldo') || str_contains($a['titulo'], 'Cartera') || str_contains($a['titulo'], 'agotado')));
    }

    public function test_impresion_estandar_y_pos(): void
    {
        $venta = Venta::first();
        $orden = OrdenServicio::first();
        $this->get("/ventas/{$venta->id}/imprimir?formato=pos")->assertOk()->assertSee('80mm', false)->assertSee($venta->numero);
        $this->get("/ventas/{$venta->id}/imprimir?formato=estandar")->assertOk()->assertDontSee('80mm', false);
        $this->get("/ordenes/{$orden->id}/imprimir?formato=pos")->assertOk()->assertSee($orden->codigo_consulta);

        // El formato predeterminado se toma de Configuración
        Configuracion::guardar(['formato_impresion' => 'pos']);
        $this->get("/ventas/{$venta->id}/imprimir")->assertSee('80mm', false);
    }

    public function test_pantalla_de_sistema_muestra_la_version(): void
    {
        $this->get('/sistema')->assertOk()->assertSee('Versión instalada');
        $this->get('/sistema/registro')->assertOk()->assertJsonStructure(['texto']);
    }
}
