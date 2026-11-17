<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerfilTest extends TestCase
{
    use RefreshDatabase;

    public function test_cualquier_rol_cambia_su_nombre_foto_y_contrasena(): void
    {
        Storage::fake();
        foreach (['vendedor', 'tecnico', 'admin'] as $rol) {
            $u = User::create(['name' => "U $rol", 'email' => "$rol@x.test", 'password' => 'Clave2026x', 'rol' => $rol]);
            $this->actingAs($u)->get(route('perfil'))->assertOk()->assertSee('Mi perfil')->assertSee("$rol@x.test");
            $this->actingAs($u)->get(route('dashboard'))->assertSee(route('perfil'), false);

            $this->actingAs($u)->put(route('perfil.update'), ['name' => "Nuevo $rol", 'foto' => UploadedFile::fake()->image('yo.jpg', 200, 200),
                'clave_actual' => 'Clave2026x', 'password' => 'Otra2026xY', 'password_confirmation' => 'Otra2026xY'])
                ->assertRedirect(route('perfil'))->assertSessionHasNoErrors();

            $u->refresh();
            $this->assertSame("Nuevo $rol", $u->name);
            $this->assertNotNull($u->foto_perfil);
            $this->assertTrue(Hash::check('Otra2026xY', $u->password));
            $this->assertSame($rol, $u->rol, 'El rol no cambia desde el perfil');
        }
    }

    public function test_la_contrasena_actual_es_obligatoria_y_debe_ser_correcta(): void
    {
        $u = User::create(['name' => 'V', 'email' => 'v@x.test', 'password' => 'Clave2026x', 'rol' => 'vendedor']);
        $this->actingAs($u)->put(route('perfil.update'), ['name' => 'V', 'password' => 'Otra2026xY', 'password_confirmation' => 'Otra2026xY'])
            ->assertSessionHasErrors('clave_actual');
        $this->actingAs($u)->put(route('perfil.update'), ['name' => 'V', 'clave_actual' => 'mala', 'password' => 'Otra2026xY', 'password_confirmation' => 'Otra2026xY'])
            ->assertSessionHasErrors('clave_actual');
        // Campos que no se pueden tocar desde el perfil
        $this->actingAs($u)->put(route('perfil.update'), ['name' => 'V', 'rol' => 'admin', 'email' => 'hack@x.test']);
        $this->assertSame(['vendedor', 'v@x.test'], [$u->fresh()->rol, $u->fresh()->email]);
        $this->assertTrue(Hash::check('Clave2026x', $u->fresh()->password));
    }
}
