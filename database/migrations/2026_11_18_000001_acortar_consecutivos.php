<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Los consecutivos pasan de seis dígitos (OS-000016) a mínimo dos (OS-16, OS-01, OS-100).
 * Convierte los números ya guardados y los textos que los citan (caja, kardex, eventos, notas).
 * Solo toca el patrón exacto PREFIJO-dddddd de V, OS, IMP y C; los códigos de producto no cambian.
 */
return new class extends Migration
{
    private const PATRON = '/\b(V|OS|IMP|C)-(\d{6})\b/';

    public function up(): void
    {
        $this->convertir(fn (array $m) => sprintf('%s-%02d', $m[1], (int) $m[2]));
    }

    public function down(): void
    {
        // Volver al formato largo: solo los números de los documentos (los textos quedan legibles igual)
        foreach (['ventas', 'ordenes_servicio', 'importaciones', 'compras'] as $tabla) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }
            DB::table($tabla)->select('id', 'numero')->orderBy('id')->each(function ($fila) use ($tabla) {
                if (preg_match('/^(V|OS|IMP|C)-(\d+)$/', $fila->numero, $m)) {
                    DB::table($tabla)->where('id', $fila->id)->update(['numero' => sprintf('%s-%06d', $m[1], (int) $m[2])]);
                }
            });
        }
    }

    private function convertir(callable $reemplazo): void
    {
        foreach (Schema::getTables() as $t) {
            $tabla = $t['name'];
            if (in_array($tabla, ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs', 'job_batches', 'password_reset_tokens'], true)
                || str_starts_with($tabla, 'sqlite_')) {
                continue;
            }
            $columnas = collect(Schema::getColumns($tabla))
                ->filter(fn ($c) => preg_match('/char|text|clob|string/i', $c['type_name'] ?? $c['type'] ?? ''))
                ->pluck('name');
            if ($columnas->isEmpty() || ! Schema::hasColumn($tabla, 'id')) {
                continue;
            }
            foreach ($columnas as $col) {
                DB::table($tabla)->select('id', $col)->where($col, 'like', '%-0%')->orderBy('id')
                    ->each(function ($fila) use ($tabla, $col, $reemplazo) {
                        $nuevo = preg_replace_callback(self::PATRON, $reemplazo, (string) $fila->{$col});
                        if ($nuevo !== $fila->{$col}) {
                            DB::table($tabla)->where('id', $fila->id)->update([$col => $nuevo]);
                        }
                    });
            }
        }
    }
};
