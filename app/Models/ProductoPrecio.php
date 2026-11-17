<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ProductoPrecio extends Model
{
    use Auditable;

    protected $fillable = ['producto_id', 'lista_precio_id', 'precio'];

    protected $casts = ['precio' => 'float'];

    public function lista()
    {
        return $this->belongsTo(ListaPrecio::class, 'lista_precio_id');
    }
}
