<?php

use App\Services\ActualizacionService;
use App\Services\RespaldoService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('respaldos:crear', function (RespaldoService $respaldos) {
    $this->info('Respaldo creado: '.$respaldos->crear('automatico'));
})->purpose('Crea un respaldo completo (base de datos + fotos) en storage/app/respaldos');

Artisan::command('sistema:actualizar', function (ActualizacionService $actualizacion) {
    $ok = $actualizacion->actualizar(fn ($linea) => $this->line($linea));

    return $ok ? 0 : 1;
})->purpose('Actualiza desde GitHub: respaldo, git pull, dependencias, migraciones y compilación');

Schedule::command('respaldos:crear')->dailyAt('23:00')->skip(fn () => config('ricambio.demo'));
Schedule::command('ricambio:reiniciar-demo')->dailyAt('03:00')->when(fn () => config('ricambio.demo'));
