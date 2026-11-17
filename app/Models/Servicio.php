<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    protected $fillable = ['nombre', 'descripcion', 'tarifa', 'dias_proximo_mantenimiento', 'activo'];

    protected $casts = ['tarifa' => 'float', 'activo' => 'boolean'];
}
