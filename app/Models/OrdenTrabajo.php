<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class OrdenTrabajo extends Model
{
    use Auditable;

    protected $fillable = ['orden_servicio_id', 'servicio_id', 'tecnico_id', 'descripcion', 'cantidad', 'valor_unitario', 'total'];

    protected $casts = ['cantidad' => 'float', 'valor_unitario' => 'float', 'total' => 'float'];

    public function orden()
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    public function tecnico()
    {
        return $this->belongsTo(Tecnico::class);
    }
}
