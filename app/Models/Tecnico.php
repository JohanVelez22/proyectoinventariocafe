<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\TieneFotoPerfil;
use Illuminate\Database\Eloquent\Model;

class Tecnico extends Model
{
    use Auditable, TieneFotoPerfil;

    protected $fillable = ['user_id', 'nombre', 'documento', 'telefono', 'especialidad', 'comision_pct', 'activo'];

    protected $casts = ['activo' => 'boolean', 'comision_pct' => 'float'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** La foto propia del técnico o, si no tiene, la de su usuario del sistema. */
    public function getAvatarAttribute(): ?Foto
    {
        return $this->foto_perfil ?? $this->user?->foto_perfil;
    }

    public function ordenes()
    {
        return $this->hasMany(OrdenServicio::class);
    }

    public function trabajos()
    {
        return $this->hasMany(OrdenTrabajo::class);
    }
}
