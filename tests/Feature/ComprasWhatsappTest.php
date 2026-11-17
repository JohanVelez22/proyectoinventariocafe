<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Compra;
use App\Models\ListaPrecio;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\CompraService;
use App\Support\Telefono;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComprasWhatsappTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Compra $compra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('rol', 'admin')->first();
        $proveedor = Proveedor::create(['tipo' => 'nacional', 'nombre' => 'Repuestos Nacionales', 'telefono' => '315 222 3344']);
        $this->compra = Compra::create(['numero' => 'C-99', 'proveedor_id' => $proveedor->id, 'fecha' => now()->toDateString(),
            'forma_pago' => 'credito', 'metodo' => 'transferencia', 'iva_pct' => 19, 'user_id' => $this->admin->id]);
    }

    public function test_valor_total_de_linea_articulo_nuevo_con_categoria_y_precio_de_venta(): void
    {
        $existente = Producto::where('codigo', '300000')->first();
        $precioAntes = (float) $existente->precio_publico;
        $cat = Categoria::firstOrCreate(['nombre' => 'Filtros']);

        // Del inventario, con el valor total de la línea (como viene en la factura)
        $this->actingAs($this->admin)->post(route('compras.items.store', $this->compra), ['producto_id' => $existente->id, 'cantidad' => 4, 'valor_total' => 10000])
            ->assertSessionHasNoErrors();
        // La misma línea al mismo costo se suma, no se duplica
        $this->actingAs($this->admin)->post(route('compras.items.store', $this->compra), ['producto_id' => $existente->id, 'cantidad' => 2, 'costo_unitario' => 2500]);
        // Artículo nuevo con categoría y precio de venta propio
        $this->actingAs($this->admin)->post(route('compras.items.store', $this->compra), ['codigo' => 'NAC-01', 'descripcion' => 'Filtro de agua',
            'categoria_id' => $cat->id, 'cantidad' => 2, 'costo_unitario' => 45000, 'precio_venta' => 99000])->assertSessionHasNoErrors();
        // Sin costo ni valor: error claro
        $this->actingAs($this->admin)->post(route('compras.items.store', $this->compra), ['producto_id' => $existente->id, 'cantidad' => 1])
            ->assertSessionHasErrors('costo_unitario');

        $items = $this->compra->items()->orderBy('id')->get();
        $this->assertCount(2, $items);
        $this->assertEquals([6, 2500, 15000], [(float) $items[0]->cantidad, (float) $items[0]->costo_unitario, (float) $items[0]->total]);

        app(CompraService::class)->recibir($this->compra->fresh());

        $nuevo = Producto::where('codigo', 'NAC-01')->first();
        $this->assertSame($cat->id, $nuevo->categoria_id);
        $this->assertEquals(99000, (float) $nuevo->precio_publico, 'El precio escrito en la compra manda');
        $this->assertEquals(2, (float) $nuevo->stock);
        $this->assertEquals($precioAntes, (float) $existente->fresh()->precio_publico, 'Sin "recalcular precio" el precio del existente se mantiene');
    }

    public function test_el_buscador_solo_muestra_costos_al_administrador(): void
    {
        $vendedor = User::create(['name' => 'V', 'email' => 'v@x.test', 'password' => 'Clave2026x', 'rol' => 'vendedor']);
        $this->actingAs($vendedor)->getJson('/buscar/productos?q=300000')->assertOk()->assertJsonMissingPath('0.costo');
        $this->actingAs($this->admin)->getJson('/buscar/productos?q=300000')->assertOk()->assertJsonStructure([['costo', 'ultimo_costo', 'precio_publico']]);
    }

    public function test_whatsapp_normaliza_numeros_y_aparece_en_las_pantallas(): void
    {
        $this->assertSame('573218555580', Telefono::whatsapp('321 855 5580'));
        $this->assertSame('573218555580', Telefono::whatsapp('+57 321-855-5580'));
        $this->assertSame('39029253205', Telefono::whatsapp('+39 02 9253205'));
        $this->assertNull(Telefono::whatsapp('601 000 0000'), 'Un fijo no tiene WhatsApp');
        $this->assertNull(Telefono::whatsapp('+57 601 000 0000'));
        $this->assertNull(Telefono::whatsapp(''));

        $cliente = Cliente::create(['tipo' => 'cliente', 'nombre' => 'Café Central', 'telefono' => '310 444 5566', 'lista_precio_id' => ListaPrecio::value('id')]);
        $this->actingAs($this->admin)->get(route('clientes.show', $cliente))->assertOk()->assertSee('https://wa.me/573104445566?text=', false);
        $this->actingAs($this->admin)->get(route('compras.show', $this->compra))->assertOk()->assertSee('wa.me/573152223344', false);
        $this->get(route('consulta'))->assertOk()->assertSee('wa.me/573218555580', false);
    }
}
