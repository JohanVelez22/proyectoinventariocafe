<?php

namespace App\Models\Concerns;

use App\Support\Auditoria;

/** El modelo deja su rastro en el registro de eventos al crearse, cambiar o eliminarse. */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($m) => Auditoria::modeloCreado($m));
        static::updated(fn ($m) => Auditoria::modeloActualizado($m));
        static::deleted(fn ($m) => Auditoria::modeloEliminado($m));
    }
}
