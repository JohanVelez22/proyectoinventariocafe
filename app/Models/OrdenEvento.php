<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrdenEvento extends Model
{
    protected $fillable = ['orden_servicio_id', 'tipo', 'estado_anterior', 'estado_nuevo', 'detalle', 'user_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
