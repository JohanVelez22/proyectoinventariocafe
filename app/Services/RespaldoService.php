<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

/**
 * Respaldo completo en un .zip dentro de storage/app/respaldos:
 *   database.sqlite (copia consistente con VACUUM INTO) o database.json (otros motores)
 *   fotos/…           todas las fotos de productos, máquinas y órdenes
 *   manifiesto.json   fecha, versión del sistema y conteos para verificar la copia
 */
class RespaldoService
{
    public const CONSERVAR = 30;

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

    public function crear(string $origen = 'manual'): string
    {
        $nombre = 'respaldo_'.now()->format('Y-m-d_His')."_{$origen}.zip";
        $zipRuta = $this->carpeta()."/{$nombre}";
        $temporal = $this->carpeta().'/.tmp_'.uniqid();
        File::ensureDirectoryExists($temporal);

        try {
            $sqlite = DB::connection()->getDriverName() === 'sqlite' && DB::transactionLevel() === 0;
            if ($sqlite) {
                $base = "$temporal/database.sqlite";
                DB::statement('VACUUM INTO ?', [$base]);
            } else {
                $base = "$temporal/database.json";
                $volcado = [];
                foreach (DB::connection()->getSchemaBuilder()->getTableListing() as $tabla) {
                    $volcado[$tabla] = DB::table($tabla)->get();
                }
                File::put($base, json_encode($volcado, JSON_UNESCAPED_UNICODE));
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
                'motor' => $sqlite ? 'sqlite' : DB::connection()->getDriverName(),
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
                    'restaurable' => in_array($f->getExtension(), ['zip', 'sqlite'], true), 'fotos' => $fotos];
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

    /** Restaura un respaldo .zip (base + fotos) o una copia .sqlite antigua. Antes guarda el estado actual. */
    public function restaurar(string $rutaArchivo): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('La restauración desde la app solo está disponible con SQLite.');
        }
        $esZip = (string) file_get_contents($rutaArchivo, false, null, 0, 2) === 'PK';
        $temporal = $this->carpeta().'/.rest_'.uniqid();
        File::ensureDirectoryExists($temporal);

        try {
            if ($esZip) {
                $zip = new ZipArchive;
                if ($zip->open($rutaArchivo) !== true || $zip->locateName('database.sqlite') === false) {
                    throw new RuntimeException('El .zip no es un respaldo válido de Ricambio Caffè.');
                }
                // Solo se extraen entradas conocidas y sin rutas relativas (evita "zip slip")
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entrada = $zip->getNameIndex($i);
                    $valida = $entrada === 'database.sqlite' || (str_starts_with($entrada, 'fotos/') && ! str_contains($entrada, '..') && ! str_ends_with($entrada, '/'));
                    if ($valida) {
                        File::ensureDirectoryExists(dirname("$temporal/$entrada"));
                        copy("zip://$rutaArchivo#$entrada", "$temporal/$entrada");
                    }
                }
                $zip->close();
                $base = "$temporal/database.sqlite";
            } else {
                $base = $rutaArchivo;
            }

            if (! str_starts_with((string) file_get_contents($base, false, null, 0, 16), 'SQLite format 3')) {
                throw new RuntimeException('El archivo no contiene una base de datos SQLite válida.');
            }

            $this->crear('antes-de-restaurar');

            $destino = DB::connection()->getConfig('database');
            DB::disconnect();
            File::delete([$destino.'-wal', $destino.'-shm']); // restos del modo WAL de la base anterior
            File::copy($base, $destino);
            DB::reconnect();
            DB::select('SELECT COUNT(*) FROM productos'); // verifica que la base restaurada abre bien

            if ($esZip && File::isDirectory("$temporal/fotos")) {
                File::deleteDirectory($this->carpetaFotos());
                File::copyDirectory("$temporal/fotos", $this->carpetaFotos());
            }
        } finally {
            File::deleteDirectory($temporal);
        }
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
