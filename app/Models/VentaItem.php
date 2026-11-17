<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VentaItem extends Model
{
    protected $fillable = ['venta_id', 'producto_id', 'descripcion', 'cantidad', 'precio_unitario', 'costo_unitario', 'total'];

    protected $casts = ['cantidad' => 'float', 'precio_unitario' => 'float', 'costo_unitario' => 'float', 'total' => 'float'];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}
