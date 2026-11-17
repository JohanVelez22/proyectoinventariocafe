<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class OrdenRepuesto extends Model
{
    use Auditable;

    protected $fillable = ['orden_servicio_id', 'producto_id', 'descripcion', 'cantidad', 'precio_unitario', 'costo_unitario', 'total'];

    protected $casts = ['cantidad' => 'float', 'precio_unitario' => 'float', 'costo_unitario' => 'float', 'total' => 'float'];

    public function orden()
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}
