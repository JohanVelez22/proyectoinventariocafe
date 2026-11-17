<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Services\PrecioService;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use Auditable;

    protected $attributes = ['stock' => 0, 'stock_minimo' => 0, 'costo_promedio' => 0, 'ultimo_costo' => 0,
        'precio_publico' => 0, 'unidad' => 'UND', 'es_servicio' => false, 'activo' => true];

    protected $fillable = ['codigo', 'descripcion', 'categoria_id', 'proveedor_id', 'marca_compatible', 'unidad',
        'ubicacion', 'hs_code', 'origen', 'peso_g', 'stock', 'stock_minimo', 'costo_promedio', 'ultimo_costo',
        'precio_publico', 'precio_sugerido', 'precio_maximo', 'es_servicio', 'activo'];

    protected $casts = [
        'stock' => 'float', 'stock_minimo' => 'float', 'costo_promedio' => 'float', 'ultimo_costo' => 'float',
        'precio_publico' => 'float', 'precio_sugerido' => 'float', 'precio_maximo' => 'float',
        'es_servicio' => 'boolean', 'activo' => 'boolean',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function fotos()
    {
        return $this->morphMany(Foto::class, 'fotografiable')->oldest('id');
    }

    /** Foto principal (la primera que se subió). */
    public function foto()
    {
        return $this->morphOne(Foto::class, 'fotografiable')->oldestOfMany();
    }

    public function precios()
    {
        return $this->hasMany(ProductoPrecio::class);
    }

    public function movimientos()
    {
        return $this->hasMany(MovimientoInventario::class)->latest('id');
    }

    public function scopeActivos($q)
    {
        return $q->where('activo', true);
    }

    public function scopeStockBajo($q)
    {
        return $q->where('activo', true)->where('es_servicio', false)->whereColumn('stock', '<=', 'stock_minimo');
    }

    public function scopeBuscar($q, ?string $texto)
    {
        if (! $texto) {
            return $q;
        }

        return $q->where(fn ($w) => $w->where('codigo', 'like', "%{$texto}%")
            ->orWhere('descripcion', 'like', "%{$texto}%")
            ->orWhere('marca_compatible', 'like', "%{$texto}%"));
    }

    public function precioPara(ListaPrecio $lista): float
    {
        return app(PrecioService::class)->precio($this, $lista);
    }

    public function getStockBajoAttribute(): bool
    {
        return ! $this->es_servicio && $this->stock <= $this->stock_minimo;
    }
}
