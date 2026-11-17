<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Compra extends Model
{
    use Auditable;

    protected $attributes = ['estado' => 'borrador', 'forma_pago' => 'contado', 'metodo' => 'efectivo', 'iva_pct' => 0,
        'subtotal' => 0, 'iva' => 0, 'total' => 0, 'actualizar_precios' => false];

    protected $fillable = ['numero', 'proveedor_id', 'factura_proveedor', 'fecha', 'forma_pago', 'metodo', 'iva_pct',
        'subtotal', 'iva', 'total', 'estado', 'actualizar_precios', 'motivo_anulacion', 'notas', 'recibida_en', 'user_id'];

    protected $casts = ['fecha' => 'date', 'recibida_en' => 'datetime', 'iva_pct' => 'float', 'subtotal' => 'float',
        'iva' => 'float', 'total' => 'float', 'actualizar_precios' => 'boolean'];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function items()
    {
        return $this->hasMany(CompraItem::class);
    }

    /** Pagos al proveedor (egresos de caja ligados a esta compra). */
    public function pagos()
    {
        return $this->morphMany(MovimientoCaja::class, 'origen');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getPagadoAttribute(): float
    {
        return (float) $this->pagos->where('anulado', false)->sum('monto');
    }

    public function getSaldoAttribute(): float
    {
        return $this->estado === 'recibida' ? max(0, round($this->total - $this->pagado, 2)) : 0;
    }
}
