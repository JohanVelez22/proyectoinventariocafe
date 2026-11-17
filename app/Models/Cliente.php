<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    use Auditable;

    public const TIPOS = [
        'usuario_final' => 'Usuario final',
        'empresa' => 'Cliente frecuente / empresa',
        'tecnico' => 'Técnico',
        'distribuidor' => 'Distribuidor / proveedor',
    ];

    /** Lista de precio que corresponde por defecto a cada tipo de cliente. */
    public const LISTA_POR_TIPO = [
        'usuario_final' => 'PUBLICO',
        'empresa' => 'CLIENTE',
        'tecnico' => 'TECNICO',
        'distribuidor' => 'DISTRIBUIDOR',
    ];

    protected $fillable = ['tipo', 'tipo_documento', 'documento', 'nombre', 'contacto', 'telefono', 'email',
        'direccion', 'ciudad', 'lista_precio_id', 'notas', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function listaPrecio()
    {
        return $this->belongsTo(ListaPrecio::class);
    }

    public function maquinas()
    {
        return $this->hasMany(Maquina::class);
    }

    public function ventas()
    {
        return $this->hasMany(Venta::class);
    }

    public function ordenes()
    {
        return $this->hasMany(OrdenServicio::class);
    }

    public function getTipoNombreAttribute(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }
}
