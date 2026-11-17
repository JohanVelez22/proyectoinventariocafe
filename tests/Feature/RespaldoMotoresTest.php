<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Venta;
use App\Services\RespaldoService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Respaldos con cualquier motor: el volcado JSON (MySQL) se restaura completo, y una base SQLite
 * se puede cargar en el motor actual (así se pasan los datos de SQLite a MySQL).
 * Corre con SQLite (phpunit.xml) y con MySQL (phpunit.mysql.xml).
 */
class RespaldoMotoresTest extends TestCase
{
    use DatabaseMigrations; // restaurar reemplaza tablas completas: sin transacción envolvente

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carpeta = storage_path('framework/testing/respaldos_'.uniqid());
        config(['ricambio.carpeta_respaldos' => $this->carpeta]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    public function test_volcado_json_se_restaura_igual_con_ids_y_valores(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        $antes = $this->huella();

        $servicio = app(RespaldoService::class);
        $json = $this->carpeta.'/respaldo_prueba.json';
        File::ensureDirectoryExists($this->carpeta);
        (fn () => $this->volcarJson($json))->call($servicio);

        // Cambios después del respaldo: deben desaparecer al restaurar
        Producto::query()->whereKey(Producto::min('id'))->update(['descripcion' => 'CAMBIADO']);
        Cliente::create(['tipo' => 'cliente', 'nombre' => 'Cliente nuevo', 'lista_precio_id' => DB::table('listas_precio')->value('id')]);

        $servicio->restaurar($json, respaldarAntes: false);

        $this->assertSame($antes, $this->huella());
        $this->assertNotSame('CAMBIADO', Producto::find(Producto::min('id'))->descripcion);
        // Los consecutivos siguen después de los id restaurados
        $nuevo = Cliente::create(['tipo' => 'cliente', 'nombre' => 'Después', 'lista_precio_id' => DB::table('listas_precio')->value('id')]);
        $this->assertGreaterThan($antes['max_cliente'], $nuevo->id);
    }

    public function test_una_base_sqlite_se_carga_en_el_motor_actual(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Base SQLite aparte, como la que tenía el sistema antes de pasar a MySQL
        $archivo = $this->carpeta.'/vieja.sqlite';
        File::ensureDirectoryExists($this->carpeta);
        touch($archivo);
        config(['database.connections.vieja' => ['driver' => 'sqlite', 'database' => $archivo, 'prefix' => '', 'foreign_key_constraints' => true]]);
        Artisan::call('migrate', ['--database' => 'vieja', '--force' => true]);
        $vieja = DB::connection('vieja');
        $lista = $vieja->table('listas_precio')->insertGetId(['codigo' => 'PUBLICO', 'nombre' => 'Público', 'ajuste_pct' => 0, 'margen_minimo_pct' => 30, 'created_at' => now(), 'updated_at' => now()]);
        $vieja->table('clientes')->insert(['id' => 57, 'tipo' => 'cliente', 'nombre' => 'Cliente de SQLite', 'lista_precio_id' => $lista, 'activo' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::purge('vieja');

        if (DB::connection()->getDriverName() === 'sqlite' && DB::connection()->getConfig('database') === ':memory:') {
            $this->markTestSkipped('Con SQLite en memoria no hay archivo que reemplazar; esta prueba es para MySQL.');
        }

        app(RespaldoService::class)->restaurar($archivo, respaldarAntes: false);

        $this->assertSame(['Cliente de SQLite'], Cliente::pluck('nombre')->all());
        $this->assertSame(57, Cliente::first()->id);
        $this->assertSame(0, Venta::count());
    }

    private function huella(): array
    {
        return [
            'productos' => Producto::count(),
            'clientes' => Cliente::count(),
            'ventas' => Venta::count(),
            'total_ventas' => round((float) Venta::sum('total'), 2),
            'stock' => round((float) Producto::sum('stock'), 2),
            'pagos' => DB::table('pagos')->count(),
            'kardex' => DB::table('movimientos_inventario')->count(),
            'max_cliente' => (int) Cliente::max('id'),
        ];
    }
}
