<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use ZipArchive;

/**
 * Respaldo completo en un .zip dentro de storage/app/respaldos:
 *   database.sqlite   copia exacta (VACUUM INTO) cuando el sistema usa SQLite
 *   database.json     todas las tablas con sus filas cuando usa MySQL u otro motor
 *   fotos/…           todas las fotos de productos, máquinas, órdenes y perfiles
 *   manifiesto.json   fecha, versión del sistema y conteos para verificar la copia
 *
 * Restaurar funciona con cualquier motor y en cualquier dirección: un respaldo de SQLite se puede
 * cargar en MySQL (así se pasaron los datos al cambiar de motor) y uno de MySQL en otro MySQL.
 */
class RespaldoService
{
    public const CONSERVAR = 30;

    /** Tablas que no se respaldan ni se restauran: se regeneran solas. */
    private const OMITIR = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sqlite_sequence'];

    public function carpeta(): string
    {
        $dir = config('ricambio.carpeta_respaldos', storage_path('app/respaldos'));
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    private function carpetaFotos(): string
    {
        return FotoService::carpetaBase().'/fotos';
    }

    private function motor(): string
    {
        return DB::connection()->getDriverName();
    }

    public function crear(string $origen = 'manual'): string
    {
        $nombre = 'respaldo_'.now()->format('Y-m-d_His')."_{$origen}.zip";
        $zipRuta = $this->carpeta()."/{$nombre}";
        $temporal = $this->carpeta().'/.tmp_'.uniqid();
        File::ensureDirectoryExists($temporal);

        try {
            $sqlite = $this->motor() === 'sqlite' && DB::transactionLevel() === 0;
            if ($sqlite) {
                $base = "$temporal/database.sqlite";
                DB::statement('VACUUM INTO ?', [$base]);
            } else {
                $base = "$temporal/database.json";
                $this->volcarJson($base);
            }

            $zip = new ZipArchive;
            if ($zip->open($zipRuta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo de respaldo.');
            }
            $zip->addFile($base, basename($base));
            $fotos = 0;
            if (File::isDirectory($this->carpetaFotos())) {
                foreach (File::allFiles($this->carpetaFotos()) as $f) {
                    $zip->addFile($f->getRealPath(), 'fotos/'.str_replace('\\', '/', $f->getRelativePathname()));
                    $zip->setCompressionName('fotos/'.str_replace('\\', '/', $f->getRelativePathname()), ZipArchive::CM_STORE); // JPG ya viene comprimido
                    $fotos++;
                }
            }
            $zip->addFromString('manifiesto.json', json_encode([
                'sistema' => 'Ricambio Caffè',
                'creado' => now()->toIso8601String(),
                'origen' => $origen,
                'version' => app(ActualizacionService::class)->version()['commit'] ?? null,
                'motor' => $this->motor(),
                'archivos_foto' => $fotos,
                'conteos' => collect(['productos', 'clientes', 'ventas', 'ordenes_servicio', 'fotos'])
                    ->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()]),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $zip->close();
        } finally {
            File::deleteDirectory($temporal);
        }

        $this->depurar();

        return $nombre;
    }

    /** Escribe todas las tablas en JSON por partes (no carga la base completa en memoria). */
    private function volcarJson(string $ruta): void
    {
        $f = fopen($ruta, 'w');
        fwrite($f, '{');
        $primera = true;
        foreach ($this->tablas(DB::connection()) as $tabla) {
            fwrite($f, ($primera ? '' : ',').json_encode($tabla).':[');
            $primera = false;
            $primeraFila = true;
            $orden = Schema::hasColumn($tabla, 'id') ? 'id' : DB::raw('1');
            DB::table($tabla)->orderBy($orden)->chunk(1000, function ($filas) use ($f, &$primeraFila) {
                foreach ($filas as $fila) {
                    fwrite($f, ($primeraFila ? '' : ',').json_encode($fila, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
                    $primeraFila = false;
                }
            });
            fwrite($f, ']');
        }
        fwrite($f, '}');
        fclose($f);
    }

    /** @return array<int, array{nombre:string, tamano:int, fecha:int, restaurable:bool, fotos:?int}> */
    public function listar(): array
    {
        return collect(File::files($this->carpeta()))
            ->filter(fn ($f) => in_array($f->getExtension(), ['zip', 'sqlite', 'json'], true) && str_starts_with($f->getFilename(), 'respaldo_'))
            ->map(function ($f) {
                $fotos = null;
                if ($f->getExtension() === 'zip' && ($m = $this->leerManifiesto($f->getRealPath()))) {
                    $fotos = $m['archivos_foto'] ?? null;
                }

                return ['nombre' => $f->getFilename(), 'tamano' => $f->getSize(), 'fecha' => $f->getMTime(),
                    'restaurable' => true, 'fotos' => $fotos];
            })
            ->sortByDesc('fecha')->values()->all();
    }

    public function ruta(string $nombre): string
    {
        // Solo nombres generados por el sistema: evita leer archivos fuera de la carpeta
        if (! preg_match('/^respaldo_[\w-]+\.(zip|sqlite|json)$/', $nombre) || ! File::exists($this->carpeta()."/$nombre")) {
            throw new RuntimeException('Respaldo no encontrado.');
        }

        return $this->carpeta()."/$nombre";
    }

    /**
     * Restaura un respaldo .zip (base + fotos), una copia .sqlite o un volcado .json, en el motor que use el sistema.
     * Antes guarda el estado actual como respaldo "antes-de-restaurar".
     */
    public function restaurar(string $rutaArchivo, bool $respaldarAntes = true): void
    {
        $temporal = $this->carpeta().'/.rest_'.uniqid();
        File::ensureDirectoryExists($temporal);

        try {
            [$base, $fotos] = $this->extraer($rutaArchivo, $temporal);
            $esSqlite = str_starts_with((string) file_get_contents($base, false, null, 0, 16), 'SQLite format 3');
            $esJson = ! $esSqlite && str_starts_with(ltrim((string) file_get_contents($base, false, null, 0, 64)), '{');
            if (! $esSqlite && ! $esJson) {
                throw new RuntimeException('El archivo no contiene un respaldo válido de Ricambio Caffè.');
            }

            if ($respaldarAntes) {
                $this->crear('antes-de-restaurar');
            }

            if ($esSqlite && $this->motor() === 'sqlite') {
                // Mismo motor: se reemplaza el archivo (rápido y exacto)
                $destino = DB::connection()->getConfig('database');
                DB::disconnect();
                File::delete([$destino.'-wal', $destino.'-shm']); // restos del modo WAL de la base anterior
                File::copy($base, $destino);
                DB::reconnect();
            } else {
                $this->cargarTablas($esSqlite ? $this->lectorSqlite($base) : $this->lectorJson($base));
            }
            DB::select('SELECT COUNT(*) FROM productos'); // verifica que la base restaurada responde

            if ($fotos && File::isDirectory("$temporal/fotos")) {
                File::deleteDirectory($this->carpetaFotos());
                File::copyDirectory("$temporal/fotos", $this->carpetaFotos());
            }
        } finally {
            DB::purge('respaldo_origen');
            File::deleteDirectory($temporal);
        }
    }

    /** @return array{0:string, 1:bool} ruta de la base extraída y si el respaldo trae fotos */
    private function extraer(string $rutaArchivo, string $temporal): array
    {
        if ((string) file_get_contents($rutaArchivo, false, null, 0, 2) !== 'PK') {
            return [$rutaArchivo, false];
        }
        $zip = new ZipArchive;
        if ($zip->open($rutaArchivo) !== true) {
            throw new RuntimeException('El .zip no es un respaldo válido de Ricambio Caffè.');
        }
        $nombreBase = collect(['database.sqlite', 'database.json'])->first(fn ($n) => $zip->locateName($n) !== false);
        if (! $nombreBase) {
            $zip->close();
            throw new RuntimeException('El .zip no es un respaldo válido de Ricambio Caffè.');
        }
        // Solo se extraen entradas conocidas y sin rutas relativas (evita "zip slip")
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entrada = $zip->getNameIndex($i);
            $valida = $entrada === $nombreBase || (str_starts_with($entrada, 'fotos/') && ! str_contains($entrada, '..') && ! str_ends_with($entrada, '/'));
            if ($valida) {
                File::ensureDirectoryExists(dirname("$temporal/$entrada"));
                copy("zip://$rutaArchivo#$entrada", "$temporal/$entrada");
            }
        }
        $zip->close();

        return ["$temporal/$nombreBase", true];
    }

    /** Lee las tablas de un archivo SQLite con una conexión temporal. */
    private function lectorSqlite(string $archivo): \Closure
    {
        config(['database.connections.respaldo_origen' => ['driver' => 'sqlite', 'database' => $archivo, 'prefix' => '', 'foreign_key_constraints' => false]]);
        DB::purge('respaldo_origen');
        $origen = DB::connection('respaldo_origen');

        return function (string $tabla, \Closure $recibir) use ($origen) {
            if (! $origen->getSchemaBuilder()->hasTable($tabla)) {
                return;
            }
            $orden = $origen->getSchemaBuilder()->hasColumn($tabla, 'id') ? 'id' : DB::raw('1');
            $origen->table($tabla)->orderBy($orden)->chunk(500, fn ($filas) => $recibir($filas->map(fn ($f) => (array) $f)->all()));
        };
    }

    private function lectorJson(string $archivo): \Closure
    {
        $datos = json_decode((string) file_get_contents($archivo), true, 512, JSON_THROW_ON_ERROR);

        return function (string $tabla, \Closure $recibir) use ($datos) {
            foreach (array_chunk($datos[$tabla] ?? [], 500) as $filas) {
                $recibir($filas);
            }
        };
    }

    /**
     * Vacía las tablas del sistema y las llena con las del respaldo, conservando los id.
     * Solo se copian columnas que existen hoy: un respaldo de una versión anterior también sirve.
     */
    private function cargarTablas(\Closure $leer): void
    {
        $conexion = DB::connection();
        $tablas = $this->tablas($conexion);
        $esquema = $conexion->getSchemaBuilder();

        $esquema->disableForeignKeyConstraints();
        try {
            foreach ($tablas as $tabla) {
                $conexion->table($tabla)->delete();
            }
            foreach ($tablas as $tabla) {
                $columnas = array_flip($esquema->getColumnListing($tabla));
                $leer($tabla, function (array $filas) use ($conexion, $tabla, $columnas) {
                    $filas = array_map(fn ($f) => array_intersect_key((array) $f, $columnas), $filas);
                    $filas = array_values(array_filter($filas));
                    if ($filas) {
                        $conexion->table($tabla)->insert($filas);
                    }
                });
            }
        } finally {
            $esquema->enableForeignKeyConstraints();
        }

        // SQLite: el contador de AUTOINCREMENT sigue a los id insertados; MySQL lo ajusta solo
        if ($conexion->getDriverName() === 'pgsql') {
            foreach ($tablas as $tabla) {
                if ($esquema->hasColumn($tabla, 'id')) {
                    $conexion->statement("SELECT setval(pg_get_serial_sequence('$tabla', 'id'), COALESCE((SELECT MAX(id) FROM $tabla), 1))");
                }
            }
        }
    }

    /** @return array<int, string> */
    private function tablas(Connection $conexion): array
    {
        // En MySQL solo las tablas de esta base (no las de otras bases del mismo servidor)
        $esquema = in_array($conexion->getDriverName(), ['mysql', 'mariadb'], true) ? $conexion->getDatabaseName() : null;

        return collect($conexion->getSchemaBuilder()->getTableListing($esquema, false))
            ->reject(fn ($t) => in_array($t, self::OMITIR, true))
            ->values()->all();
    }

    public function leerManifiesto(string $zipRuta): ?array
    {
        $zip = new ZipArchive;
        if ($zip->open($zipRuta) !== true) {
            return null;
        }
        $json = $zip->getFromName('manifiesto.json');
        $zip->close();

        return $json ? json_decode($json, true) : null;
    }

    private function depurar(): void
    {
        collect($this->listar())->slice(self::CONSERVAR)->each(fn ($r) => File::delete($this->carpeta().'/'.$r['nombre']));
    }
}
