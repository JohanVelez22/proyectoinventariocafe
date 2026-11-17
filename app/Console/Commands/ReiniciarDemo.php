<?php

namespace App\Console\Commands;

use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** Deja la demo como nueva: base de datos de prueba y fotos de prueba. Solo funciona con RICAMBIO_DEMO=true. */
class ReiniciarDemo extends Command
{
    protected $signature = 'ricambio:reiniciar-demo';

    protected $description = 'Reinicia la base de datos de la demo (solo en modo demostración)';

    public function handle(): int
    {
        if (! config('ricambio.demo')) {
            $this->error('Solo se puede usar en modo demostración (RICAMBIO_DEMO=true). Nunca borra los datos reales.');

            return self::FAILURE;
        }

        $db = config('database.connections.sqlite.database');
        if (! file_exists($db)) {
            touch($db);
        }

        $this->call('migrate:fresh', ['--force' => true]);
        $this->call('db:seed', ['--force' => true]);
        $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);

        $fotos = config('ricambio.carpeta_privada').DIRECTORY_SEPARATOR.'fotos';
        File::deleteDirectory($fotos);

        $this->info('Demo reiniciada.');

        return self::SUCCESS;
    }
}
