<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportacionItem extends Model
{
    protected $fillable = ['importacion_id', 'producto_id', 'codigo', 'descripcion', 'cantidad', 'precio_moneda',
        'peso_g', 'factor_ganancia', 'factor_gastos', 'precio_sugerido', 'precio_maximo', 'costo_unitario', 'precio_calculado'];

    protected $casts = [
        'cantidad' => 'float', 'precio_moneda' => 'float', 'factor_ganancia' => 'float', 'factor_gastos' => 'float',
        'precio_sugerido' => 'float', 'precio_maximo' => 'float', 'costo_unitario' => 'float', 'precio_calculado' => 'float',
    ];

    public function importacion()
    {
        return $this->belongsTo(Importacion::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }
}
