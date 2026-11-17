<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompraItem extends Model
{
    protected $fillable = ['compra_id', 'producto_id', 'codigo', 'descripcion', 'categoria_id', 'cantidad', 'costo_unitario', 'total', 'precio_venta'];

    protected $casts = ['cantidad' => 'float', 'costo_unitario' => 'float', 'total' => 'float'];

    public function compra()
    {
        return $this->belongsTo(Compra::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }
}
