<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Venta extends Model
{
    use Auditable;

    protected $attributes = ['estado' => 'activa', 'subtotal' => 0, 'descuento' => 0, 'total' => 0, 'costo_total' => 0];

    protected $fillable = ['numero', 'cliente_id', 'lista_precio_id', 'fecha', 'subtotal', 'descuento', 'total',
        'costo_total', 'estado', 'motivo_anulacion', 'notas', 'user_id'];

    protected $casts = ['fecha' => 'date', 'subtotal' => 'float', 'descuento' => 'float', 'total' => 'float', 'costo_total' => 'float'];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function listaPrecio()
    {
        return $this->belongsTo(ListaPrecio::class);
    }

    public function items()
    {
        return $this->hasMany(VentaItem::class);
    }

    public function pagos()
    {
        return $this->morphMany(Pago::class, 'pagable');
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
        return $this->estado === 'anulada' ? 0 : max(0, $this->total - $this->pagado);
    }

    public function getUtilidadAttribute(): float
    {
        return $this->total - $this->costo_total;
    }
}
