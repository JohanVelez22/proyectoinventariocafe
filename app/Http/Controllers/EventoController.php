<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use App\Models\User;
use App\Support\Auditoria;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Administración → Eventos: trazabilidad de todo lo que pasa en el sistema (solo administrador). */
class EventoController extends Controller
{
    public function index(Request $request)
    {
        $eventos = self::consulta($request)->with('user.fotos')->paginate(30)->withQueryString();

        return view('eventos.index', [
            'eventos' => $eventos,
            'usuarios' => User::orderBy('name')->get(['id', 'name']),
            'desde' => self::desde($request),
            'hasta' => self::hasta($request),
            'resumen' => self::consulta($request)->reorder()->selectRaw('accion, count(*) as n')->groupBy('accion')->pluck('n', 'accion'),
        ]);
    }

    public function show(Evento $evento)
    {
        $evento->load('user.fotos');
        $campos = collect(array_keys(($evento->antes ?? []) + ($evento->despues ?? [])));

        return view('eventos.show', [
            'evento' => $evento,
            'campos' => $campos,
            'enlace' => Auditoria::enlace($evento->modulo, $evento->registro_id),
            'historial' => $evento->registro_id ? Evento::where('modulo', $evento->modulo)->where('registro_id', $evento->registro_id)->count() : 0,
        ]);
    }

    /** Filtros compartidos por la pantalla y la exportación. Con un registro concreto se ve su historial completo. */
    public static function consulta(Request $r): Builder
    {
        $porRegistro = $r->filled('modulo') && ctype_digit((string) $r->registro);

        return Evento::query()
            ->when($porRegistro, fn ($q) => $q->where('modulo', $r->modulo)->where('registro_id', (int) $r->registro))
            ->when(! $porRegistro, fn ($q) => $q->where('created_at', '>=', self::desde($r).' 00:00:00')
                ->where('created_at', '<=', self::hasta($r).' 23:59:59'))
            ->when(! $porRegistro && $r->filled('modulo'), fn ($q) => $q->where('modulo', $r->modulo))
            ->when($r->filled('accion'), fn ($q) => $q->where('accion', $r->accion))
            ->when($r->filled('usuario'), fn ($q) => $q->where('user_id', (int) $r->usuario))
            ->when($r->filled('q'), function ($q) use ($r) {
                $t = '%'.str_replace(['%', '_'], ['\%', '\_'], trim((string) $r->q)).'%';
                $q->where(fn ($w) => $w->where('descripcion', 'like', $t)->orWhere('referencia', 'like', $t)
                    ->orWhere('usuario_nombre', 'like', $t)->orWhere('ip', 'like', $t));
            })
            ->orderByDesc('id');
    }

    public static function desde(Request $r): string
    {
        return self::fecha($r->input('desde'), now()->subDays(6)->toDateString());
    }

    public static function hasta(Request $r): string
    {
        return self::fecha($r->input('hasta'), now()->toDateString());
    }

    private static function fecha(?string $v, string $defecto): string
    {
        return $v && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : $defecto;
    }
}
