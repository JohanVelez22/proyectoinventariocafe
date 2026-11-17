<?php

namespace App\Models;

use App\Support\Auditoria;
use Illuminate\Database\Eloquent\Model;

/** Un evento del registro de trazabilidad (ver App\Support\Auditoria). */
class Evento extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'usuario_nombre', 'accion', 'modulo', 'registro_id', 'referencia', 'descripcion',
        'antes', 'despues', 'ip', 'navegador'];

    protected $casts = ['antes' => 'array', 'despues' => 'array', 'created_at' => 'datetime'];

    public const ACCIONES = [
        'creado' => ['Creado', 'bg-emerald-100 text-emerald-800'],
        'actualizado' => ['Actualizado', 'bg-sky-100 text-sky-800'],
        'estado' => ['Cambio de estado', 'bg-indigo-100 text-indigo-800'],
        'eliminado' => ['Eliminado', 'bg-red-100 text-red-700'],
        'anulado' => ['Anulado', 'bg-red-100 text-red-700'],
        'cancelado' => ['Cancelado', 'bg-red-100 text-red-700'],
        'cerrado' => ['Caja cerrada', 'bg-amber-100 text-amber-800'],
        'reabierto' => ['Caja reabierta', 'bg-orange-100 text-orange-800'],
        'login' => ['Ingreso', 'bg-teal-100 text-teal-800'],
        'logout' => ['Salida', 'bg-slate-100 text-slate-700'],
        'login_fallido' => ['Ingreso fallido', 'bg-red-100 text-red-700'],
        'respaldo' => ['Respaldo', 'bg-violet-100 text-violet-800'],
        'restaurado' => ['Restauración', 'bg-orange-100 text-orange-800'],
        'sistema' => ['Sistema', 'bg-slate-100 text-slate-700'],
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getAccionNombreAttribute(): string
    {
        return self::ACCIONES[$this->accion][0] ?? ucfirst(str_replace('_', ' ', $this->accion));
    }

    public function getAccionClaseAttribute(): string
    {
        return self::ACCIONES[$this->accion][1] ?? 'bg-slate-100 text-slate-700';
    }

    public function getModuloNombreAttribute(): string
    {
        return Auditoria::MODULOS[$this->modulo] ?? ucfirst((string) $this->modulo);
    }

    /** "Google Chrome 131 · Windows 10/11" a partir del texto técnico del navegador. */
    public function getDispositivoAttribute(): ?string
    {
        $ua = $this->navegador;
        if (! $ua) {
            return null;
        }
        $nav = match (true) {
            (bool) preg_match('/Edg\/(\d+)/', $ua, $m) => 'Edge '.$m[1],
            (bool) preg_match('/OPR\/(\d+)/', $ua, $m) => 'Opera '.$m[1],
            (bool) preg_match('/Firefox\/(\d+)/', $ua, $m) => 'Firefox '.$m[1],
            (bool) preg_match('/(?:Chrome|CriOS)\/(\d+)/', $ua, $m) => 'Chrome '.$m[1],
            (bool) preg_match('/Version\/(\d+).*Safari/', $ua, $m) => 'Safari '.$m[1],
            default => 'Navegador',
        };
        $so = match (true) {
            str_contains($ua, 'Windows NT 10') => 'Windows 10/11',
            str_contains($ua, 'Windows') => 'Windows',
            (bool) preg_match('/Android ([\d.]+)/', $ua, $m) => 'Android '.$m[1],
            (bool) preg_match('/(iPhone|iPad).*OS (\d+)/', $ua, $m) => ($m[1] === 'iPad' ? 'iPad' : 'iPhone').' iOS '.$m[2],
            str_contains($ua, 'Mac OS X') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => null,
        };
        if (! preg_match('/Mozilla|Chrome|Safari|Firefox/', $ua)) {
            return mb_substr($ua, 0, 60);
        }

        return $nav.($so ? " · $so" : '');
    }

    public function getEsMovilAttribute(): bool
    {
        return (bool) preg_match('/Android|iPhone|iPad|Mobile/', (string) $this->navegador);
    }
}
