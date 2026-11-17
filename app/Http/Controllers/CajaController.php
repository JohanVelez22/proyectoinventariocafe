<?php

namespace App\Http\Controllers;

use App\Models\CierreCaja;
use App\Models\ConceptoCaja;
use App\Models\MovimientoCaja;
use App\Services\CajaService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CajaController extends Controller
{
    public function __construct(private CajaService $caja) {}

    /** Libro de caja con filtros y el resumen del día. */
    public function index(Request $request)
    {
        $desde = $request->input('desde', now()->toDateString());
        $hasta = $request->input('hasta', now()->toDateString() >= $desde ? now()->toDateString() : $desde);
        $movimientos = MovimientoCaja::with('concepto', 'user')
            ->whereDate('fecha', '>=', $desde)->whereDate('fecha', '<=', $hasta)
            ->when($request->tipo, fn ($q, $t) => $q->where('tipo', $t))
            ->when($request->concepto, fn ($q, $c) => $q->where('concepto_caja_id', $c))
            ->when($request->metodo, fn ($q, $m) => $q->where('metodo', $m))
            ->when($request->estado === 'anulados', fn ($q) => $q->where('anulado', true), fn ($q) => $q->when($request->estado !== 'todos', fn ($w) => $w->where('anulado', false)))
            ->latest('fecha')->latest('id')->paginate(40)->withQueryString();

        $vigentes = MovimientoCaja::vigentes()->whereDate('fecha', '>=', $desde)->whereDate('fecha', '<=', $hasta)
            ->when($request->tipo, fn ($q, $t) => $q->where('tipo', $t))
            ->when($request->concepto, fn ($q, $c) => $q->where('concepto_caja_id', $c))
            ->when($request->metodo, fn ($q, $m) => $q->where('metodo', $m));

        return view('caja.index', [
            'movimientos' => $movimientos,
            'desde' => $desde, 'hasta' => $hasta,
            'totales' => ['ingresos' => (float) (clone $vigentes)->where('tipo', 'ingreso')->sum('monto'), 'egresos' => (float) (clone $vigentes)->where('tipo', 'egreso')->sum('monto')],
            'hoy' => $this->caja->resumen(now()->toDateString()),
            'cerradoHoy' => $this->caja->diaCerrado(now()->toDateString()),
            'conceptos' => ConceptoCaja::where('activo', true)->orderBy('tipo')->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'tipo' => 'required|in:ingreso,egreso',
            'concepto_caja_id' => ['required', Rule::exists('conceptos_caja', 'id')->where('activo', true)],
            'monto' => 'required|numeric|min:1',
            'metodo' => ['required', Rule::in(array_keys(CajaService::METODOS))],
            'fecha' => 'nullable|date|before_or_equal:today',
            'tercero' => 'nullable|string|max:150',
            'descripcion' => 'required|string|max:255',
        ]);
        $concepto = ConceptoCaja::findOrFail($d['concepto_caja_id']);
        abort_if($concepto->clave !== null, 422, 'Ese concepto lo registra el sistema automáticamente.');
        $this->caja->registrar($d['tipo'], $concepto, (float) $d['monto'], $d['metodo'], $d['fecha'] ?? null, $d['tercero'] ?? null, $d['descripcion']);

        return back()->with('ok', ucfirst($d['tipo']).' registrado.');
    }

    public function anular(Request $request, MovimientoCaja $movimiento)
    {
        abort_unless($request->user()->rol === 'admin', 403, 'Solo el administrador anula movimientos de caja.');
        $d = $request->validate(['motivo' => 'required|string|max:255']);
        $this->caja->anular($movimiento, $d['motivo']);

        return back()->with('ok', 'Movimiento anulado.');
    }

    public function conceptos(Request $request)
    {
        abort_unless($request->user()->rol === 'admin', 403);
        $d = $request->validate(['nombre' => 'required|string|max:80', 'tipo' => 'required|in:ingreso,egreso', 'es_gasto' => 'nullable|boolean']);
        ConceptoCaja::create($d + ['es_gasto' => $request->boolean('es_gasto', $d['tipo'] === 'egreso')]);

        return back()->with('ok', 'Concepto creado.');
    }

    // ─── Cierre de caja ─────────────────────────────────────────────

    public function cierres()
    {
        return view('caja.cierres', ['cierres' => CierreCaja::with('user')->latest('fecha')->paginate(31)]);
    }

    public function cierre(Request $request)
    {
        $fecha = $request->input('fecha', now()->toDateString());
        abort_if($fecha > now()->toDateString(), 422, 'No se puede cerrar un día futuro.');
        $cierre = CierreCaja::whereDate('fecha', $fecha)->first();

        return view('caja.cierre', [
            'fecha' => $fecha,
            'cierre' => $cierre,
            'resumen' => $this->caja->resumen($fecha, $cierre?->base_inicial),
            'movimientos' => MovimientoCaja::with('concepto')->whereDate('fecha', $fecha)->orderBy('id')->get(),
        ]);
    }

    public function cerrar(Request $request)
    {
        $d = $request->validate([
            'fecha' => 'required|date|before_or_equal:today',
            'base_inicial' => 'required|numeric|min:0',
            'efectivo_contado' => 'required|numeric|min:0',
            'base_siguiente' => 'required|numeric|min:0',
            'observaciones' => 'nullable|string|max:1000',
        ]);
        $existente = CierreCaja::whereDate('fecha', $d['fecha'])->first();
        abort_if($existente && ! $existente->abierto, 422, 'Ese día ya está cerrado.');
        $c = $this->caja->cerrar($d['fecha'], (float) $d['base_inicial'], (float) $d['efectivo_contado'], (float) $d['base_siguiente'], $d['observaciones'] ?? null);

        return redirect()->route('caja.cierre', ['fecha' => $c->fecha->toDateString()])->with('ok', 'Caja cerrada.');
    }

    public function reabrir(Request $request, CierreCaja $cierre)
    {
        abort_unless($request->user()->rol === 'admin', 403, 'Solo el administrador reabre un cierre.');
        $this->caja->reabrir($cierre);

        return back()->with('ok', 'Cierre reabierto: se pueden registrar o anular movimientos de ese día y volver a cerrarlo.');
    }
}
