<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

/**
 * Respaldos de la base de datos en storage/app/respaldos.
 * - SQLite: copia consistente con VACUUM INTO (se puede restaurar desde la app).
 * - Otros motores: volcado JSON de todas las tablas (para restaurar con soporte técnico).
 */
class RespaldoService
{
    public const CONSERVAR = 30;

    public function carpeta(): string
    {
        $dir = storage_path('app/respaldos');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    public function crear(string $origen = 'manual'): string
    {
        $nombre = 'respaldo_'.now()->format('Y-m-d_His')."_{$origen}";
        $driver = DB::connection()->getDriverName();

        // VACUUM no se puede ejecutar dentro de una transacción: en ese caso se usa el volcado JSON
        if ($driver === 'sqlite' && DB::transactionLevel() === 0) {
            $ruta = $this->carpeta()."/{$nombre}.sqlite";
            DB::statement('VACUUM INTO ?', [$ruta]);
        } else {
            $ruta = $this->carpeta()."/{$nombre}.json";
            $volcado = [];
            foreach (DB::connection()->getSchemaBuilder()->getTableListing() as $tabla) {
                $volcado[$tabla] = DB::table($tabla)->get();
            }
            File::put($ruta, json_encode($volcado, JSON_UNESCAPED_UNICODE));
        }
        $this->depurar();

        return basename($ruta);
    }

    /** @return array<int, array{nombre:string, tamano:int, fecha:int, restaurable:bool}> */
    public function listar(): array
    {
        return collect(File::files($this->carpeta()))
            ->filter(fn ($f) => in_array($f->getExtension(), ['sqlite', 'json'], true))
            ->map(fn ($f) => ['nombre' => $f->getFilename(), 'tamano' => $f->getSize(), 'fecha' => $f->getMTime(), 'restaurable' => $f->getExtension() === 'sqlite'])
            ->sortByDesc('fecha')->values()->all();
    }

    public function ruta(string $nombre): string
    {
        // Solo nombres generados por el sistema: evita leer archivos fuera de la carpeta
        if (! preg_match('/^respaldo_[\w-]+\.(sqlite|json)$/', $nombre) || ! File::exists($this->carpeta()."/$nombre")) {
            throw new RuntimeException('Respaldo no encontrado.');
        }

        return $this->carpeta()."/$nombre";
    }

    /** Restaura una copia SQLite. Antes guarda un respaldo del estado actual por seguridad. */
    public function restaurar(string $rutaArchivo): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('La restauración desde la app solo está disponible con SQLite.');
        }
        $cabecera = (string) file_get_contents($rutaArchivo, false, null, 0, 16);
        if (! str_starts_with($cabecera, 'SQLite format 3')) {
            throw new RuntimeException('El archivo no es una base de datos SQLite válida.');
        }
        $this->crear('antes-de-restaurar');

        $destino = DB::connection()->getConfig('database');
        DB::disconnect();
        File::copy($rutaArchivo, $destino);
        DB::reconnect();
        DB::select('SELECT COUNT(*) FROM productos'); // verifica que la base restaurada abre bien
    }

    private function depurar(): void
    {
        collect($this->listar())->slice(self::CONSERVAR)->each(fn ($r) => File::delete($this->carpeta().'/'.$r['nombre']));
    }
}
