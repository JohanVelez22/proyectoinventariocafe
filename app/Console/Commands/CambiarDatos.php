<?php

namespace App\Console\Commands;

use App\Models\Configuracion;
use App\Models\Producto;
use App\Models\User;
use App\Services\FotoService;
use App\Services\RespaldoService;
use App\Support\Auditoria;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Cambia los datos del sistema entre la demostración y el inventario real.
 *
 *   php artisan ricambio:datos demo   Inventario real de la factura 8724 + Excel, más ventas, órdenes, clientes y caja de ejemplo.
 *   php artisan ricambio:datos real   Inventario real de la factura 8724 + Excel, sin ningún movimiento de ejemplo (para empezar a trabajar).
 *
 * Antes de cambiar SIEMPRE crea un respaldo completo (Respaldos → restaurar lo devuelve todo como estaba).
 * Se conservan: usuarios (con su contraseña y foto), configuración, márgenes de las listas de precio y las fotos de los repuestos.
 * Se reemplazan: clientes, proveedores, técnicos, máquinas, ventas, órdenes, importaciones, compras, caja y kardex.
 */
class CambiarDatos extends Command
{
    protected $signature = 'ricambio:datos {modo : demo o real} {--force : No pedir confirmación}';

    protected $description = 'Carga los datos de demostración o restaura el inventario real (factura 8724 + Excel), con respaldo previo';

    /** Cuentas que crea la demostración: no se conservan al volver a los datos reales. */
    private const CUENTAS_DEMO = ['ventas@ricambio.test', 'tecnico@ricambio.test', 'tecnica2@ricambio.test'];

    public function handle(RespaldoService $respaldos): int
    {
        $modo = strtolower((string) $this->argument('modo'));
        if (! in_array($modo, ['demo', 'real'], true)) {
            $this->error('Use "demo" o "real". Ejemplo: php artisan ricambio:datos real');

            return self::INVALID;
        }

        $this->line($modo === 'demo'
            ? 'Se cargará la DEMOSTRACIÓN: inventario real de la factura 8724 con ventas, órdenes, clientes y caja de ejemplo.'
            : 'Se restaurará el INVENTARIO REAL: 263 referencias de la factura 8724 con el costeo del Excel, sin movimientos de ejemplo.');
        $this->line('Se conservan usuarios, configuración, márgenes de las listas y fotos de los repuestos.');
        $this->warn('Se reemplazan clientes, proveedores, técnicos, máquinas, ventas, órdenes, importaciones, compras, caja y kardex.');
        if (! $this->option('force') && ! $this->confirm('¿Continuar? Primero se hará un respaldo completo', false)) {
            $this->info('Cancelado. No se cambió nada.');

            return self::SUCCESS;
        }

        // 1. Respaldo completo: si algo no era lo esperado, Respaldos → restaurar lo devuelve todo
        $respaldo = $respaldos->crear("antes-de-{$modo}");
        $this->info('Respaldo creado: '.basename($respaldo));

        // 2. Lo que se conserva
        $guardado = $this->tomarConservado($modo);

        // 3. Base nueva con el inventario real (y los datos de ejemplo si es demo)
        Cache::flush();
        $this->call('migrate:fresh', ['--force' => true]);
        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);
        if ($modo === 'demo') {
            $this->call('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        }

        // 4. Devolver lo conservado
        Auditoria::sinRegistro(fn () => $this->devolverConservado($guardado));
        $this->limpiarFotosHuerfanas();
        Cache::flush();
        Auditoria::registrar('sistema', 'sistema', $modo === 'demo' ? 'Cargó los datos de demostración' : 'Restauró el inventario real (factura 8724 + Excel)',
            despues: ['respaldo previo' => basename($respaldo), 'repuestos' => Producto::count()], referencia: basename($respaldo));

        $p = Producto::count();
        $u = (float) Producto::sum('stock');
        $this->newLine();
        $this->info($modo === 'demo' ? 'Demostración cargada.' : 'Inventario real restaurado.');
        $this->line("Repuestos: {$p} · unidades en bodega: ".number_format($u, 0, ',', '.').' · usuarios: '.User::count());
        $this->line('Para deshacer: Respaldos > '.basename($respaldo).' > Restaurar.');

        return self::SUCCESS;
    }

    private function tomarConservado(string $modo): array
    {
        $usuarios = DB::table('users')->get()
            ->reject(fn ($u) => $modo === 'real' && in_array($u->email, self::CUENTAS_DEMO, true))
            ->values();

        return [
            'usuarios' => $usuarios,
            'fotos_usuarios' => DB::table('fotos')->where('fotografiable_type', 'usuario')
                ->whereIn('fotografiable_id', $usuarios->pluck('id'))->get(),
            'fotos_productos' => DB::table('fotos')->where('fotos.fotografiable_type', 'producto')
                ->join('productos', 'productos.id', '=', 'fotos.fotografiable_id')
                ->select('fotos.*', 'productos.codigo as producto_codigo')->get(),
            'configuracion' => DB::table('configuraciones')->pluck('valor', 'clave')->all(),
            'listas' => DB::table('listas_precio')->get(['codigo', 'ajuste_pct', 'margen_minimo_pct']),
        ];
    }

    private function devolverConservado(array $g): void
    {
        DB::transaction(function () use ($g) {
            if ($g['configuracion']) {
                Configuracion::guardar($g['configuracion']);
            }
            foreach ($g['listas'] as $l) {
                DB::table('listas_precio')->where('codigo', $l->codigo)
                    ->update(['ajuste_pct' => $l->ajuste_pct, 'margen_minimo_pct' => $l->margen_minimo_pct]);
            }

            // Usuarios: el mismo correo conserva su contraseña, nombre, rol y estado; los demás se vuelven a crear
            $nuevoId = [];
            foreach ($g['usuarios'] as $u) {
                $datos = ['name' => $u->name, 'password' => $u->password, 'rol' => $u->rol, 'activo' => $u->activo,
                    'remember_token' => null, 'email_verified_at' => $u->email_verified_at];
                $existente = DB::table('users')->where('email', $u->email)->value('id');
                if ($existente) {
                    DB::table('users')->where('id', $existente)->update($datos + ['updated_at' => now()]);
                    $nuevoId[$u->id] = $existente;
                } else {
                    $nuevoId[$u->id] = DB::table('users')->insertGetId($datos + ['email' => $u->email,
                        'created_at' => $u->created_at, 'updated_at' => now()]);
                }
            }

            $productoId = DB::table('productos')->pluck('id', 'codigo');
            $volver = function ($foto, string $tipo, ?int $id) {
                if (! $id) {
                    return;
                }
                $fila = collect((array) $foto)->except(['id', 'producto_codigo'])->all();
                DB::table('fotos')->insert(['fotografiable_type' => $tipo, 'fotografiable_id' => $id, 'user_id' => null] + $fila);
            };
            foreach ($g['fotos_usuarios'] as $f) {
                $volver($f, 'usuario', $nuevoId[$f->fotografiable_id] ?? null);
            }
            foreach ($g['fotos_productos'] as $f) {
                $volver($f, 'producto', $productoId[$f->producto_codigo] ?? null);
            }
        });
    }

    /** Borra del disco las fotos de máquinas, órdenes y técnicos que ya no existen (siguen en el respaldo). */
    private function limpiarFotosHuerfanas(): void
    {
        $base = FotoService::carpetaBase();
        if (! is_dir($base.'/fotos')) {
            return;
        }
        $servicio = app(FotoService::class);
        $vigentes = DB::table('fotos')->pluck('ruta')
            ->flatMap(fn ($r) => [str_replace('\\', '/', $base.'/'.$r), str_replace('\\', '/', $servicio->rutaMiniatura($base.'/'.$r))])
            ->flip();
        foreach (File::allFiles($base.'/fotos') as $archivo) {
            if (! isset($vigentes[str_replace('\\', '/', $archivo->getPathname())])) {
                File::delete($archivo->getPathname());
            }
        }
    }
}
