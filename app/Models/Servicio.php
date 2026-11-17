<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    use Auditable;

    protected $fillable = ['nombre', 'descripcion', 'tarifa', 'dias_proximo_mantenimiento', 'activo'];

    protected $casts = ['tarifa' => 'float', 'activo' => 'boolean'];
}
