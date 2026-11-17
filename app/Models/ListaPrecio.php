<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ListaPrecio extends Model
{
    use Auditable;

    protected $table = 'listas_precio';

    protected $fillable = ['codigo', 'nombre', 'ajuste_pct', 'margen_minimo_pct', 'orden', 'activo'];

    protected $casts = ['ajuste_pct' => 'float', 'margen_minimo_pct' => 'float', 'activo' => 'boolean'];

    public function clientes()
    {
        return $this->hasMany(Cliente::class);
    }

    public function scopeActivas($q)
    {
        return $q->where('activo', true)->orderBy('orden');
    }
}
