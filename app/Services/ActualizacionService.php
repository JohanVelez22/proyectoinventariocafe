<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Actualiza el sistema desde el repositorio de GitHub:
 * respaldo completo → git pull → composer install → migraciones → compilar interfaz → limpiar cachés.
 * Si un paso falla se detiene y deja el respaldo previo para volver atrás.
 * Rutas de git/composer/npm en config/ricambio.php (.env: RICAMBIO_GIT, RICAMBIO_COMPOSER, RICAMBIO_NPM).
 */
class ActualizacionService
{
    public const REGISTRO = 'logs/actualizacion.log';

    private function bin(string $nombre): string
    {
        return (string) config("ricambio.$nombre", $nombre);
    }

    private function git(array $args, int $timeout = 60)
    {
        return Process::path(base_path())->timeout($timeout)->run(array_merge([$this->bin('git')], $args));
    }

    public function version(): array
    {
        $r = $this->git(['log', '-1', '--format=%h|%cI|%s']);
        if (! $r->successful() || ! trim($r->output())) {
            return ['commit' => null];
        }
        [$commit, $fecha, $mensaje] = explode('|', trim($r->output()), 3) + [null, null, null];
        $rama = trim($this->git(['rev-parse', '--abbrev-ref', 'HEAD'])->output());
        $remoto = trim($this->git(['remote', 'get-url', 'origin'])->output());

        return ['commit' => $commit, 'fecha' => $fecha, 'mensaje' => $mensaje, 'rama' => $rama,
            'remoto' => $remoto ?: null, 'cambios_locales' => trim($this->git(['status', '--porcelain', '--untracked-files=no'])->output()) !== ''];
    }

    /** Consulta GitHub y devuelve los cambios que llegarían. */
    public function buscar(): array
    {
        $v = $this->version();
        if (! $v['commit']) {
            throw new RuntimeException('Esta instalación no es un repositorio git.');
        }
        if (! $v['remoto']) {
            throw new RuntimeException('Aún no hay un repositorio de GitHub conectado (remoto "origin").');
        }
        $f = $this->git(['fetch', '--quiet', 'origin'], 120);
        if (! $f->successful()) {
            throw new RuntimeException('No se pudo consultar GitHub: '.trim($f->errorOutput() ?: $f->output()));
        }
        $rango = "HEAD..origin/{$v['rama']}";
        $pendientes = array_values(array_filter(explode("\n", trim($this->git(['log', '--format=%h · %s', $rango])->output()))));

        return ['pendientes' => $pendientes, 'version' => $v];
    }

    /** Ejecuta la actualización escribiendo cada paso en storage/logs/actualizacion.log. */
    public function actualizar(?callable $salida = null): bool
    {
        $log = storage_path(self::REGISTRO);
        File::put($log, '');
        $escribir = function (string $linea) use ($log, $salida) {
            File::append($log, '['.now()->format('H:i:s')."] $linea\n");
            $salida && $salida($linea);
        };

        try {
            $v = $this->version();
            if ($v['cambios_locales']) {
                throw new RuntimeException('Hay archivos del sistema modificados en este equipo; no se actualiza para no perderlos.');
            }
            $escribir('1/6 Creando respaldo completo (base de datos + fotos)…');
            $escribir('    '.app(RespaldoService::class)->crear('antes-de-actualizar'));

            $pasos = [
                ['2/6 Descargando cambios de GitHub…', [$this->bin('git'), 'pull', '--ff-only', 'origin', $v['rama']]],
                ['3/6 Instalando dependencias de PHP…', [$this->bin('composer'), 'install', '--no-interaction', '--prefer-dist', '--optimize-autoloader']],
                ['4/6 Actualizando la base de datos…', [PHP_BINARY, 'artisan', 'migrate', '--force']],
                ['5/6 Compilando la interfaz…', [$this->bin('npm'), 'ci', '--no-audit', '--no-fund'], [$this->bin('npm'), 'run', 'build']],
                ['6/6 Limpiando cachés…', [PHP_BINARY, 'artisan', 'optimize:clear']],
            ];
            foreach ($pasos as $paso) {
                $titulo = array_shift($paso);
                $comandos = $paso;
                $escribir($titulo);
                foreach ($comandos as $cmd) {
                    $r = Process::path(base_path())->timeout(900)->run($cmd);
                    if (! $r->successful()) {
                        throw new RuntimeException(basename($cmd[0]).' falló: '.mb_substr(trim($r->errorOutput() ?: $r->output()), -600));
                    }
                }
            }
            $escribir('✔ Sistema actualizado a la versión '.($this->version()['commit'] ?? '?').'.');

            return true;
        } catch (\Throwable $e) {
            $escribir('✖ '.$e->getMessage());
            $escribir('  La base de datos y las fotos quedaron respaldadas antes de empezar (ver Respaldos).');

            return false;
        }
    }

    /** Lanza la actualización en segundo plano para no cortar la petición web. */
    public function lanzarEnSegundoPlano(): void
    {
        File::put(storage_path(self::REGISTRO), '['.now()->format('H:i:s')."] Iniciando actualización…\n");
        $php = escapeshellarg(PHP_BINARY);
        $artisan = escapeshellarg(base_path('artisan'));
        if (PHP_OS_FAMILY === 'Windows') {
            pclose(popen("start \"\" /B $php $artisan sistema:actualizar > NUL 2>&1", 'r'));
        } else {
            exec("nohup $php $artisan sistema:actualizar > /dev/null 2>&1 &");
        }
    }

    public function registro(): string
    {
        $log = storage_path(self::REGISTRO);

        return File::exists($log) ? File::get($log) : '';
    }
}
