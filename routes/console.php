<?php

use App\Services\RespaldoService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('respaldos:crear', function (RespaldoService $respaldos) {
    $this->info('Respaldo creado: '.$respaldos->crear('automatico'));
})->purpose('Crea un respaldo de la base de datos en storage/app/respaldos');

Schedule::command('respaldos:crear')->dailyAt('23:00');
