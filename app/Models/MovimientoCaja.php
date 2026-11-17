<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class MovimientoCaja extends Model
{
    use Auditable;

    protected $table = 'movimientos_caja';

    protected $attributes = ['anulado' => false, 'metodo' => 'efectivo'];

    protected $fillable = ['fecha', 'tipo', 'concepto_caja_id', 'metodo', 'monto', 'tercero', 'descripcion',
        'origen_type', 'origen_id', 'anulado', 'motivo_anulacion', 'user_id'];

    protected $casts = ['fecha' => 'date', 'monto' => 'float', 'anulado' => 'boolean'];

    public function concepto()
    {
        return $this->belongsTo(ConceptoCaja::class, 'concepto_caja_id');
    }

    public function origen()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeVigentes($q)
    {
        return $q->where('anulado', false);
    }

    /** Monto con signo: + ingreso, − egreso. */
    public function getNetoAttribute(): float
    {
        return $this->tipo === 'ingreso' ? $this->monto : -$this->monto;
    }
}
