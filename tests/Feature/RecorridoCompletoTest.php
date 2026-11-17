<?php

namespace Tests\Feature;

use App\Models;
use App\Models\User;
use App\Services\ReporteDatos;
use App\Services\VentaService;
use App\Support\Auditoria;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Recorre TODAS las pantallas (GET) con los tres roles sobre los datos de demostración:
 * ninguna puede responder con error del servidor, y los permisos deben cumplirse (403 donde corresponde).
 */
class RecorridoCompletoTest extends TestCase
{
    use RefreshDatabase;

    private const SIN_RECORRER = ['logout', 'storage/{path}', 'respaldos/{nombre}', 'fotos/{foto}/{tamano?}', 'up', 'sistema/registro'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DemoSeeder::class);
        // Un evento de cada tipo para que las pantallas de eventos tengan qué mostrar
        $this->actingAs(User::where('rol', 'admin')->first());
        Models\Cliente::first()->update(['telefono' => '300 000 0000']);
    }

    private function parametros(): array
    {
        return [
            'cliente' => Models\Cliente::query()->value('id'), 'compra' => Models\Compra::query()->value('id'),
            'evento' => Models\Evento::query()->value('id'), 'importacion' => Models\Importacion::query()->value('id'),
            'maquina' => Models\Maquina::query()->value('id'), 'orden' => Models\OrdenServicio::query()->value('id'),
            'producto' => Models\Producto::query()->value('id'), 'proveedor' => Models\Proveedor::query()->value('id'),
            'servicio' => Models\Servicio::query()->value('id'), 'tecnico' => Models\Tecnico::query()->value('id'),
            'usuario' => User::query()->value('id'), 'venta' => Models\Venta::query()->value('id'),
        ];
    }

    private function urls(): array
    {
        $p = $this->parametros();
        $urls = [];
        foreach (Route::getRoutes() as $ruta) {
            if (! in_array('GET', $ruta->methods(), true) || in_array($ruta->uri(), self::SIN_RECORRER, true) || str_starts_with($ruta->uri(), '_')) {
                continue;
            }
            if ($ruta->uri() === 'exportar/{conjunto}/{formato}') {
                foreach (ReporteDatos::CONJUNTOS as $c) {
                    $urls[] = "/exportar/$c/excel".($c === 'importacion' ? '?id='.$p['importacion'] : '');
                }

                continue;
            }
            $uri = preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => (string) ($p[$m[1]] ?? 'X'), $ruta->uri());
            if (! str_contains($uri, 'X')) {
                $urls[] = '/'.ltrim($uri, '/');
            }
        }
        // Pantallas con filtros habituales
        array_push($urls, '/productos?q=junta', '/ventas?desde=2026-01-01&hasta=2026-12-31', '/ordenes?estado=todas', '/reportes?desde=2026-01-01&hasta=2026-12-31',
            '/reportes/operaciones?tipo=ventas', '/eventos?accion=actualizado', '/eventos?modulo=cliente&registro='.$p['cliente'], '/buscar?q=os', '/caja?tipo=ingreso');

        return array_unique($urls);
    }

    public function test_ninguna_pantalla_falla_con_ningun_rol(): void
    {
        $fallas = [];
        $prohibidas = [];
        foreach (['admin', 'vendedor', 'tecnico'] as $rol) {
            $usuario = User::where('rol', $rol)->first();
            foreach ($this->urls() as $url) {
                $estado = $this->actingAs($usuario)->get($url)->getStatusCode();
                if ($estado >= 500) {
                    $fallas[] = "$rol $url → $estado";
                }
                if ($estado === 403) {
                    $prohibidas[$rol][] = $url;
                }
            }
        }
        $this->assertSame([], $fallas, "Pantallas con error:\n".implode("\n", $fallas));

        // El administrador lo ve todo; vendedor y técnico no ven eventos, usuarios, respaldos ni configuración
        $this->assertSame([], $prohibidas['admin'] ?? [], 'El administrador no puede tener pantallas prohibidas');
        foreach (['vendedor', 'tecnico'] as $rol) {
            foreach (['/eventos', '/usuarios', '/respaldos', '/configuracion', '/sistema'] as $url) {
                $this->assertContains($url, $prohibidas[$rol] ?? [], "$rol no debería entrar a $url");
            }
        }
    }

    public function test_los_eventos_registran_ventas_anulaciones_e_ingresos(): void
    {
        $admin = User::where('rol', 'admin')->first();
        $antes = Models\Evento::count();

        // Ingreso fallido y correcto
        auth()->logout();
        $this->post('/login', ['email' => $admin->email, 'password' => 'NoEsLaClave1']);
        $this->assertDatabaseHas('eventos', ['accion' => 'login_fallido', 'referencia' => $admin->email]);
        $this->post('/login', ['email' => $admin->email, 'password' => 'Ricambio2026!']);
        $this->assertDatabaseHas('eventos', ['accion' => 'login', 'user_id' => $admin->id]);

        // Venta y anulación con motivo
        $this->actingAs($admin);
        $producto = Models\Producto::where('stock', '>', 2)->first();
        $venta = app(VentaService::class)->crear(Models\Cliente::first(), [['producto_id' => $producto->id, 'cantidad' => 1]]);
        $this->assertDatabaseHas('eventos', ['accion' => 'creado', 'modulo' => 'venta', 'registro_id' => $venta->id, 'referencia' => $venta->numero]);
        app(VentaService::class)->anular($venta, 'Cliente desistió');
        $anulacion = Models\Evento::where('accion', 'anulado')->where('modulo', 'venta')->latest('id')->first();
        $this->assertNotNull($anulacion);
        $this->assertStringContainsString('Cliente desistió', $anulacion->descripcion);

        // El cambio de stock por la venta no llena el registro (eso lo guarda el kardex)
        $this->assertFalse(Models\Evento::where('modulo', 'producto')->where('registro_id', $producto->id)->exists());

        // Cambio de contraseña: nunca se guarda la clave
        $admin->update(['password' => 'OtraClave2026']);
        $e = Models\Evento::where('modulo', 'usuario')->latest('id')->first();
        $this->assertSame('(cambiada)', $e->despues['password']);
        $this->assertStringNotContainsString('OtraClave', json_encode($e->getAttributes()));

        // Cargas masivas no dejan eventos
        $n = Models\Evento::count();
        Auditoria::sinRegistro(fn () => Models\Cliente::first()->update(['ciudad' => 'Pereira']));
        $this->assertSame($n, Models\Evento::count());
        $this->assertGreaterThan($antes, $n);

        // Pantallas
        $this->actingAs($admin)->get('/eventos?modulo=venta&registro='.$venta->id)->assertOk()->assertSee($venta->numero)->assertSee('Anulado');
        $this->actingAs($admin)->get('/eventos/'.$anulacion->id)->assertOk()->assertSee('Cliente desistió');
        $this->actingAs($admin)->get('/exportar/eventos/pdf?modulo=venta&registro='.$venta->id)->assertOk();
    }
}
