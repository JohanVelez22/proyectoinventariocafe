<?php

namespace App\Console\Commands;

use App\Services\RespaldoService;
use App\Support\Auditoria;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Carga un respaldo (.zip), una base SQLite (.sqlite) o un volcado (.json) en la base que use el sistema.
 * Sirve para pasar los datos de SQLite a MySQL:
 *   php artisan migrate --force
 *   php artisan ricambio:restaurar database/database.sqlite
 */
class RestaurarRespaldo extends Command
{
    protected $signature = 'ricambio:restaurar {archivo : Ruta del .zip, .sqlite o .json} {--force : No pedir confirmación}';

    protected $description = 'Carga un respaldo o una base SQLite en la base de datos actual (sirve para pasar de SQLite a MySQL)';

    public function handle(RespaldoService $respaldos): int
    {
        $archivo = $this->argument('archivo');
        $ruta = is_file($archivo) ? $archivo : base_path($archivo);
        if (! is_file($ruta)) {
            $this->error("No se encontró el archivo: $archivo");

            return self::FAILURE;
        }

        $base = config('database.connections.'.config('database.default').'.database');
        $this->warn('Se reemplazará toda la información de la base "'.$base.'" ('.config('database.default').') por la del archivo.');
        if (! $this->option('force') && ! $this->confirm('¿Continuar? Antes se guarda un respaldo del estado actual.')) {
            return self::FAILURE;
        }

        try {
            Auditoria::sinRegistro(fn () => $respaldos->restaurar(realpath($ruta)));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach (['productos', 'clientes', 'ventas', 'ordenes_servicio', 'compras', 'users'] as $tabla) {
            $this->line(str_pad($tabla, 18).\DB::table($tabla)->count());
        }
        $this->info('Datos cargados.');

        return self::SUCCESS;
    }
}
