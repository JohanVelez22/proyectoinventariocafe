<?php

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\EnvioUnico;
use App\Http\Middleware\ModoDemo;
use App\Http\Middleware\Rol;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['rol' => Rol::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->web(append: [CabecerasSeguridad::class, ModoDemo::class, EnvioUnico::class]);
        // Solo el túnel que corre en este mismo equipo (cloudflared) puede indicar https y la IP real del visitante
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
