<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
    use Auditable;

    protected $table = 'proveedores';

    protected $fillable = ['tipo', 'documento', 'nombre', 'pais', 'ciudad', 'moneda', 'contacto', 'telefono',
        'email', 'sitio_web', 'notas', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function productos()
    {
        return $this->hasMany(Producto::class);
    }

    public function importaciones()
    {
        return $this->hasMany(Importacion::class);
    }
}
