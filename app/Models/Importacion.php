<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Importacion extends Model
{
    use Auditable;

    protected $table = 'importaciones';

    public const METODOS_FLETE = [
        'prorrateo_peso' => 'Prorratear flete por peso',
        'prorrateo_valor' => 'Prorratear flete por valor',
        'tarifa_gramo' => 'Tarifa fija por gramo (Excel hojas 3-4)',
        'fijo_linea' => 'Valor fijo por línea (Excel hojas 1-2, corregido)',
    ];

    protected $attributes = ['estado' => 'borrador', 'iva_como_costo' => true, 'actualizar_precios' => true,
        'metodo_flete' => 'prorrateo_valor', 'flete_moneda' => 0, 'otros_costos_cop' => 0];

    protected $fillable = ['numero', 'proveedor_id', 'factura_proveedor', 'fecha', 'moneda', 'trm', 'arancel_pct',
        'iva_pct', 'iva_como_costo', 'metodo_flete', 'flete_moneda', 'otros_costos_cop', 'tarifa_gramo',
        'fijo_linea_cop', 'peso_neto_kg', 'guia', 'estado', 'actualizar_precios', 'recibida_en', 'notas', 'user_id'];

    protected $casts = [
        'fecha' => 'date', 'recibida_en' => 'datetime', 'iva_como_costo' => 'boolean', 'actualizar_precios' => 'boolean',
        'trm' => 'float', 'arancel_pct' => 'float', 'iva_pct' => 'float', 'flete_moneda' => 'float',
        'otros_costos_cop' => 'float', 'tarifa_gramo' => 'float', 'fijo_linea_cop' => 'float', 'peso_neto_kg' => 'float',
    ];

    public function proveedor()
    {
        return $this->belongsTo(Proveedor::class);
    }

    public function items()
    {
        return $this->hasMany(ImportacionItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getEditableAttribute(): bool
    {
        return $this->estado === 'borrador';
    }
}
