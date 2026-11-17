<?php

namespace Tests\Feature;

use App\Models\Foto;
use App\Models\Tecnico;
use App\Models\User;
use App\Services\FotoService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class FotosPerfilTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = User::where('email', 'admin@ricambio.test')->first();
    }

    private function datosUsuario(array $extra = []): array
    {
        return $extra + ['name' => 'Ana Prueba', 'email' => 'ana@ricambio.test', 'rol' => 'vendedor', 'activo' => 1,
            'password' => 'Clave2026x', 'password_confirmation' => 'Clave2026x'];
    }

    public function test_usuario_con_foto_se_reemplaza_y_se_quita(): void
    {
        $this->actingAs($this->admin)->post(route('usuarios.store'), $this->datosUsuario(['foto' => UploadedFile::fake()->image('ana.jpg', 900, 700)]))
            ->assertRedirect(route('usuarios.index'));
        $ana = User::where('email', 'ana@ricambio.test')->first();
        $primera = $ana->foto_perfil;
        $this->assertNotNull($primera);
        $this->assertFileExists(app(FotoService::class)->rutaArchivo($primera));
        $this->actingAs($this->admin)->get(route('fotos.ver', [$primera, 'min']))->assertOk();

        // Reemplazar: queda una sola foto
        $this->actingAs($this->admin)->put(route('usuarios.update', $ana), $this->datosUsuario(['password' => '', 'password_confirmation' => '',
            'foto' => UploadedFile::fake()->image('ana2.png', 500, 500)]))->assertSessionHasNoErrors();
        $this->assertSame(1, Foto::where('fotografiable_type', 'usuario')->where('fotografiable_id', $ana->id)->count());
        $this->assertNull(Foto::find($primera->id));

        // Quitar
        $this->actingAs($this->admin)->put(route('usuarios.update', $ana), $this->datosUsuario(['password' => '', 'password_confirmation' => '', 'quitar_foto' => 1]));
        $this->assertNull($ana->fresh()->foto_perfil);

        // La lista muestra la inicial cuando no hay foto
        $this->actingAs($this->admin)->get(route('usuarios.index'))->assertOk()->assertSee('avatar-inicial', false);
    }

    public function test_tecnico_con_foto_propia_o_la_de_su_usuario(): void
    {
        $usuario = User::create(['name' => 'Téc Uno', 'email' => 't1@ricambio.test', 'password' => 'Clave2026x', 'rol' => 'tecnico']);
        $usuario->cambiarFotoPerfil(UploadedFile::fake()->image('u.jpg', 400, 400));
        $tec = Tecnico::create(['nombre' => 'Téc Uno', 'comision_pct' => 10, 'user_id' => $usuario->id]);
        $this->assertSame($usuario->foto_perfil->id, $tec->avatar->id, 'Sin foto propia usa la del usuario');

        $this->actingAs($this->admin)->put(route('tecnicos.update', $tec), ['nombre' => 'Téc Uno', 'comision_pct' => 10, 'user_id' => $usuario->id, 'activo' => 1,
            'foto' => UploadedFile::fake()->image('t.jpg', 600, 600)])->assertSessionHasNoErrors();
        $tec->refresh();
        $this->assertNotNull($tec->foto_perfil);
        $this->assertSame($tec->foto_perfil->id, $tec->avatar->id, 'La foto propia tiene prioridad');
        $this->actingAs($this->admin)->get(route('tecnicos.index'))->assertOk()->assertSee(route('fotos.ver', [$tec->foto_perfil, 'min']), false);
    }

    public function test_foto_invalida_y_contrasena_sin_mayusculas_se_rechazan(): void
    {
        $this->actingAs($this->admin)->post(route('usuarios.store'), $this->datosUsuario(['foto' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('foto');
        $this->actingAs($this->admin)->post(route('usuarios.store'), $this->datosUsuario(['password' => 'clave2026x', 'password_confirmation' => 'clave2026x']))
            ->assertSessionHasErrors('password');
        $this->assertDatabaseMissing('users', ['email' => 'ana@ricambio.test']);
    }

    public function test_un_tecnico_no_puede_borrar_fotos_de_perfil(): void
    {
        $this->admin->cambiarFotoPerfil(UploadedFile::fake()->image('a.jpg', 400, 400));
        $tecnico = User::create(['name' => 'Téc', 'email' => 'tx@ricambio.test', 'password' => 'Clave2026x', 'rol' => 'tecnico']);
        $this->actingAs($tecnico)->delete(route('fotos.destroy', $this->admin->foto_perfil))->assertForbidden();
        $this->assertNotNull($this->admin->fresh()->foto_perfil);
    }
}
