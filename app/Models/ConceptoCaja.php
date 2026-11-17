<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ConceptoCaja extends Model
{
    use Auditable;

    protected $table = 'conceptos_caja';

    protected $fillable = ['nombre', 'tipo', 'clave', 'es_gasto', 'activo'];

    protected $attributes = ['es_gasto' => true, 'activo' => true];

    protected $casts = ['es_gasto' => 'boolean', 'activo' => 'boolean'];

    /** Conceptos que usa el sistema automáticamente: [nombre, tipo, es gasto operativo]. */
    public const SISTEMA = [
        'venta' => ['Venta de repuestos', 'ingreso', false],
        'taller' => ['Servicio de taller', 'ingreso', false],
        'compra' => ['Compra de mercancía', 'egreso', false],
    ];

    public static function porClave(string $clave): self
    {
        [$nombre, $tipo, $gasto] = self::SISTEMA[$clave];

        return static::firstOrCreate(['clave' => $clave], ['nombre' => $nombre, 'tipo' => $tipo, 'es_gasto' => $gasto]);
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoCaja::class);
    }
}
