<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MovimientoInventario extends Model
{
    protected $table = 'movimientos_inventario';

    public const TIPOS = [
        'inventario_inicial' => 'Inventario inicial',
        'entrada_importacion' => 'Entrada por importación',
        'entrada_compra' => 'Entrada por compra nacional',
        'devolucion_compra' => 'Salida por anulación de compra',
        'salida_venta' => 'Salida por venta',
        'devolucion_venta' => 'Devolución (venta anulada)',
        'salida_servicio' => 'Salida a orden de servicio',
        'devolucion_servicio' => 'Devolución de orden de servicio',
        'ajuste_entrada' => 'Ajuste (entrada)',
        'ajuste_salida' => 'Ajuste (salida)',
    ];

    protected $fillable = ['producto_id', 'tipo', 'cantidad', 'costo_unitario', 'saldo', 'costo_promedio',
        'referencia_type', 'referencia_id', 'detalle', 'user_id'];

    protected $casts = ['cantidad' => 'float', 'saldo' => 'float', 'costo_unitario' => 'float', 'costo_promedio' => 'float'];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function referencia()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getTipoNombreAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }
}
