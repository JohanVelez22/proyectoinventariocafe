<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proveedor extends Model
{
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
