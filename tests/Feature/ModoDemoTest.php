<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Consecutivo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModoDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@ricambio.test')->first();
    }

    public function test_en_demo_se_bloquea_actualizar_restaurar_y_editar_cuentas_de_prueba(): void
    {
        config(['ricambio.demo' => true]);
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('sistema.actualizar'))->assertForbidden();
        $this->actingAs($admin)->postJson(route('respaldos.restaurar'))->assertForbidden();
        $this->actingAs($admin)->from(route('usuarios.index'))
            ->put(route('usuarios.update', $admin), ['name' => 'Otro', 'email' => 'otro@x.test', 'rol' => 'vendedor'])
            ->assertRedirect(route('usuarios.index'))->assertSessionHasErrors('demo');

        $this->assertSame('admin@ricambio.test', $admin->fresh()->email);

        // Nombre y foto sí: se puede probar todo sin dejar a los demás sin acceso
        Storage::fake();
        $this->actingAs($admin)->put(route('usuarios.update', $admin), ['name' => 'Admin con foto', 'email' => $admin->email, 'rol' => 'admin', 'activo' => '1',
            'foto' => UploadedFile::fake()->image('yo.jpg', 300, 300)])->assertSessionHasNoErrors();
        $this->assertSame('Admin con foto', $admin->fresh()->name);
        $this->assertNotNull($admin->fresh()->foto_perfil);
        $this->actingAs($admin)->put(route('usuarios.update', $admin), ['name' => 'X', 'email' => $admin->email, 'rol' => 'admin', 'password' => 'Nueva2026x', 'password_confirmation' => 'Nueva2026x'])
            ->assertSessionHasErrors('demo');
        $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertSee('Versión de demostración');
    }

    public function test_fuera_de_demo_no_hay_franja_ni_cuentas_y_el_reinicio_se_niega(): void
    {
        config(['ricambio.demo' => false]);
        $this->get('/login')->assertOk()->assertDontSee('Cuentas de demostración');
        $this->actingAs($this->admin())->get(route('dashboard'))->assertDontSee('Versión de demostración');

        $this->artisan('ricambio:reiniciar-demo')->assertFailed();
        $this->assertDatabaseHas('users', ['email' => 'admin@ricambio.test']);
    }

    public function test_login_de_demo_muestra_las_cuentas(): void
    {
        config(['ricambio.demo' => true]);
        $this->get('/login')->assertOk()->assertSee('Cuentas de demostración')->assertSee('Técnico');
    }

    public function test_consecutivos_con_minimo_dos_digitos(): void
    {
        DB::table('consecutivos')->where('tipo', 'orden')->delete();
        $numeros = DB::transaction(fn () => collect(range(1, 100))->map(fn () => Consecutivo::siguiente('orden')));
        $this->assertSame(['OS-01', 'OS-09', 'OS-10', 'OS-99', 'OS-100'], [$numeros[0], $numeros[8], $numeros[9], $numeros[98], $numeros[99]]);
    }
}
