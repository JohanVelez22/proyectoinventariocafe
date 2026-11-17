<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Foto extends Model
{
    use Auditable;

    public const ETAPAS = ['general' => 'General', 'antes' => 'Antes', 'durante' => 'Durante', 'despues' => 'Después'];

    /** Alias públicos (en la URL) de los modelos que admiten fotos. */
    public const TIPOS = ['producto' => Producto::class, 'maquina' => Maquina::class, 'orden' => OrdenServicio::class];

    protected $fillable = ['fotografiable_type', 'fotografiable_id', 'etapa', 'ruta', 'nombre_original', 'descripcion',
        'ancho', 'alto', 'tamano', 'user_id'];

    public function fotografiable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getUrlAttribute(): string
    {
        return route('fotos.ver', $this);
    }

    public function getMiniaturaAttribute(): string
    {
        return route('fotos.ver', [$this, 'min']);
    }

    public function getEtapaNombreAttribute(): string
    {
        return self::ETAPAS[$this->etapa] ?? $this->etapa;
    }
}
