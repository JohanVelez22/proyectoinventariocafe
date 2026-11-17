<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class CierreCaja extends Model
{
    use Auditable;

    protected $table = 'cierres_caja';

    protected $fillable = ['fecha', 'base_inicial', 'ingresos', 'egresos', 'por_metodo', 'efectivo_esperado',
        'efectivo_contado', 'diferencia', 'base_siguiente', 'movimientos', 'observaciones', 'abierto', 'user_id'];

    protected $attributes = ['abierto' => false];

    protected $casts = ['fecha' => 'date', 'por_metodo' => 'array', 'abierto' => 'boolean', 'base_inicial' => 'float',
        'ingresos' => 'float', 'egresos' => 'float', 'efectivo_esperado' => 'float', 'efectivo_contado' => 'float',
        'diferencia' => 'float', 'base_siguiente' => 'float'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
