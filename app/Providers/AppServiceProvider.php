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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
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

        // En desarrollo, las consultas N+1 quedan anotadas en storage/logs (sin romper la pantalla)
        if (! $this->app->isProduction()) {
            Model::preventLazyLoading();
            Model::handleLazyLoadingViolationUsing(fn ($modelo, $relacion) => logger()->warning('Carga diferida (N+1): '.$modelo::class.'::'.$relacion));
        }
    }
}
