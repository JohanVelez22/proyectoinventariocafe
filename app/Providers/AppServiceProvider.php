<?php

namespace App\Providers;

use App\Models\Compra;
use App\Models\Importacion;
use App\Models\Maquina;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Tecnico;
use App\Models\User;
use App\Models\Venta;
use App\Support\Auditoria;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Nombres cortos y estables en las relaciones polimórficas (kardex, pagos, fotos):
        // la base de datos no depende de los nombres de clase de PHP.
        Relation::enforceMorphMap([
            'producto' => Producto::class,
            'maquina' => Maquina::class,
            'orden' => OrdenServicio::class,
            'venta' => Venta::class,
            'importacion' => Importacion::class,
            'compra' => Compra::class,
            'pago' => Pago::class,
            'usuario' => User::class,
            'tecnico' => Tecnico::class,
        ]);

        // Trazabilidad de sesiones (Administración → Eventos)
        Event::listen(Login::class, fn (Login $e) => Auditoria::registrar('login', 'sesion', 'Ingresó al sistema', $e->user, usuario: $e->user));
        Event::listen(Logout::class, fn (Logout $e) => $e->user && Auditoria::registrar('logout', 'sesion', 'Cerró sesión', $e->user, usuario: $e->user));
        Event::listen(Failed::class, function (Failed $e) {
            $correo = mb_substr((string) ($e->credentials['email'] ?? ''), 0, 150);
            $motivo = $e->user ? ($e->user->activo ? 'contraseña incorrecta' : 'usuario inactivo') : 'correo no registrado';
            Auditoria::registrar('login_fallido', 'sesion', "Intento de ingreso fallido ($motivo)", null,
                despues: ['correo' => $correo, 'resultado' => ucfirst($motivo)], referencia: $correo);
        });

        // En desarrollo, las consultas N+1 quedan anotadas en storage/logs (sin romper la pantalla)
        if (! $this->app->isProduction()) {
            Model::preventLazyLoading();
            Model::handleLazyLoadingViolationUsing(fn ($modelo, $relacion) => logger()->warning('Carga diferida (N+1): '.$modelo::class.'::'.$relacion));
        }
    }
}
