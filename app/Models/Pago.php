<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    public const METODOS = [
        'efectivo' => 'Efectivo', 'transferencia' => 'Transferencia', 'tarjeta' => 'Tarjeta',
        'nequi' => 'Nequi', 'daviplata' => 'Daviplata',
    ];

    protected $attributes = ['anulado' => false];

    protected $fillable = ['pagable_type', 'pagable_id', 'fecha', 'monto', 'metodo', 'referencia', 'anulado', 'user_id'];

    protected $casts = ['fecha' => 'date', 'monto' => 'float', 'anulado' => 'boolean'];

    public function pagable()
    {
        return $this->morphTo();
    }
}
