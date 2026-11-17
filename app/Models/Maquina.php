<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Maquina extends Model
{
    use Auditable;

    public const TIPOS = [
        'espresso' => 'Espresso tradicional',
        'superautomatica' => 'Superautomática',
        'molino' => 'Molino',
        'filtro' => 'Cafetera de filtro',
        'granizadora' => 'Granizadora',
        'otra' => 'Otra',
    ];

    protected $fillable = ['cliente_id', 'tipo', 'marca', 'modelo', 'serie', 'grupos', 'voltaje', 'fecha_compra',
        'ubicacion', 'proximo_mantenimiento', 'notas', 'activo'];

    protected $casts = ['fecha_compra' => 'date', 'proximo_mantenimiento' => 'date', 'activo' => 'boolean'];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function fotos()
    {
        return $this->morphMany(Foto::class, 'fotografiable')->oldest('id');
    }

    public function ordenes()
    {
        return $this->hasMany(OrdenServicio::class)->latest('fecha_ingreso')->latest('id');
    }

    public function getNombreAttribute(): string
    {
        return trim("{$this->marca} {$this->modelo}").($this->serie ? " · S/N {$this->serie}" : '');
    }

    public function getTipoNombreAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }
}
