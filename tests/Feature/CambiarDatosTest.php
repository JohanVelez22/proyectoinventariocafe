<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\Foto;
use App\Models\ListaPrecio;
use App\Models\MovimientoCaja;
use App\Models\OrdenServicio;
use App\Models\Producto;
use App\Models\User;
use App\Models\Venta;
use App\Services\FotoService;
use App\Services\RespaldoService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CambiarDatosTest extends TestCase
{
    use DatabaseMigrations;

    public function test_de_demo_a_real_y_de_vuelta_conservando_usuarios_configuracion_y_fotos(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertGreaterThan(0, Venta::count());

        // Lo que el usuario cambió y debe sobrevivir
        $admin = User::where('email', 'admin@ricambio.test')->first();
        $admin->update(['password' => 'MiClaveReal2026']);
        $admin->cambiarFotoPerfil(UploadedFile::fake()->image('yo.jpg', 400, 400));
        $propio = User::create(['name' => 'Socia', 'email' => 'socia@empresa.co', 'password' => 'Socia2026x', 'rol' => 'vendedor']);
        Configuracion::guardar(['empresa_nombre' => 'Ricambio Real SAS', 'trm' => '4100']);
        ListaPrecio::where('codigo', 'TECNICO')->update(['ajuste_pct' => -18]);
        $producto = Producto::where('codigo', '300000')->first();
        app(FotoService::class)->guardar(UploadedFile::fake()->image('p.jpg', 500, 500), $producto);
        $respaldosAntes = count(app(RespaldoService::class)->listar());

        $this->artisan('ricambio:datos', ['modo' => 'real', '--force' => true])->assertSuccessful();

        // Inventario real limpio: las 263 referencias con las 2.451 unidades de la factura, sin movimientos de ejemplo
        $this->assertSame(263, Producto::count());
        $this->assertEquals(2451, (float) Producto::sum('stock'));
        $this->assertSame(0, Venta::count());
        $this->assertSame(0, OrdenServicio::count());
        $this->assertSame(0, MovimientoCaja::count());

        // Conservado
        $admin = User::where('email', 'admin@ricambio.test')->first();
        $this->assertTrue(Hash::check('MiClaveReal2026', $admin->password));
        $this->assertNotNull($admin->foto_perfil);
        $this->assertNotNull(User::where('email', 'socia@empresa.co')->first());
        $this->assertNull(User::where('email', 'tecnico@ricambio.test')->first(), 'Las cuentas de la demo no pasan a los datos reales');
        $this->assertSame('Ricambio Real SAS', Configuracion::valor('empresa_nombre'));
        $this->assertEquals(-18, ListaPrecio::where('codigo', 'TECNICO')->value('ajuste_pct'));
        $this->assertSame(1, Producto::where('codigo', '300000')->first()->fotos()->count());
        $this->assertFileExists(app(FotoService::class)->rutaArchivo(Foto::where('fotografiable_type', 'producto')->first()));

        // Respaldo previo creado
        $this->assertSame($respaldosAntes + 1, count(app(RespaldoService::class)->listar()));

        // Y de nuevo a la demo
        $this->artisan('ricambio:datos', ['modo' => 'demo', '--force' => true])->assertSuccessful();
        $this->assertGreaterThan(0, Venta::count());
        $this->assertTrue(Hash::check('MiClaveReal2026', User::where('email', 'admin@ricambio.test')->value('password')));
        $this->assertNotNull(User::where('email', 'tecnico@ricambio.test')->first());
    }

    public function test_modo_invalido_y_cancelar_no_cambian_nada(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->artisan('ricambio:datos', ['modo' => 'otro'])->assertExitCode(2);
        $this->artisan('ricambio:datos', ['modo' => 'real'])
            ->expectsConfirmation('¿Continuar? Primero se hará un respaldo completo', 'no')->assertSuccessful();
        $this->assertSame(263, Producto::count());
    }
}
