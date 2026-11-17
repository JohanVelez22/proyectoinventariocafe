<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductoPrecio extends Model
{
    protected $fillable = ['producto_id', 'lista_precio_id', 'precio'];

    protected $casts = ['precio' => 'float'];

    public function lista()
    {
        return $this->belongsTo(ListaPrecio::class, 'lista_precio_id');
    }
}
