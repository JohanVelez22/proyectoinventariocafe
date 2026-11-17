<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tecnico extends Model
{
    protected $fillable = ['user_id', 'nombre', 'documento', 'telefono', 'especialidad', 'comision_pct', 'activo'];

    protected $casts = ['activo' => 'boolean', 'comision_pct' => 'float'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function ordenes()
    {
        return $this->hasMany(OrdenServicio::class);
    }

    public function trabajos()
    {
        return $this->hasMany(OrdenTrabajo::class);
    }
}
