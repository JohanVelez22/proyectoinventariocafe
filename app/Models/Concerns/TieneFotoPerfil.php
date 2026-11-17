<?php

namespace App\Models\Concerns;

use App\Models\Foto;
use App\Services\FotoService;
use Illuminate\Http\UploadedFile;

/**
 * Foto de perfil (usuarios y técnicos): una sola foto, guardada con el mismo sistema privado de las fotos del taller
 * (redimensionada, con miniatura, incluida en los respaldos y servida solo con sesión).
 */
trait TieneFotoPerfil
{
    public function fotos()
    {
        return $this->morphMany(Foto::class, 'fotografiable')->latest('id');
    }

    public function getFotoPerfilAttribute(): ?Foto
    {
        return $this->relationLoaded('fotos') ? $this->fotos->first() : $this->fotos()->first();
    }

    /** Reemplaza o quita la foto. Sin archivo y sin $quitar no cambia nada. */
    public function cambiarFotoPerfil(?UploadedFile $archivo, bool $quitar = false): void
    {
        if (! $archivo && ! $quitar) {
            return;
        }
        $servicio = app(FotoService::class);
        foreach ($this->fotos()->get() as $anterior) {
            $servicio->eliminar($anterior);
        }
        if ($archivo) {
            ini_set('memory_limit', '512M');
            $servicio->guardar($archivo, $this, 'general', 'Foto de perfil');
        }
        $this->unsetRelation('fotos');
    }
}
