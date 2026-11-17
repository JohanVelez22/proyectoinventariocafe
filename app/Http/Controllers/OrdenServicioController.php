<?php

namespace App\Http\Controllers;

use App\Models\Maquina;
use App\Models\OrdenRepuesto;
use App\Models\OrdenServicio;
use App\Models\OrdenTrabajo;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Servicio;
use App\Models\Tecnico;
use App\Services\OrdenServicioService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrdenServicioController extends Controller
{
    public function __construct(private OrdenServicioService $servicio) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $ordenes = OrdenServicio::with('cliente', 'maquina', 'tecnico.fotos', 'tecnico.user.fotos', 'pagos')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('numero', 'like', "%$t%")
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%$t%"))
                ->orWhereHas('maquina', fn ($m) => $m->where('serie', 'like', "%$t%")->orWhere('marca', 'like', "%$t%"))))
            ->when($request->estado === 'abiertas' || ! $request->filled('estado'), fn ($q) => $q->abiertas())
            ->when($request->filled('estado') && ! in_array($request->estado, ['abiertas', 'todas']), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->tecnico, fn ($q, $t) => $q->where('tecnico_id', $t))
            // Un técnico ve por defecto solo sus órdenes
            ->when($user->rol === 'tecnico' && $user->tecnico && ! $request->filled('tecnico'), fn ($q) => $q->where('tecnico_id', $user->tecnico->id))
            ->latest('id')->paginate(25)->withQueryString();

        return view('ordenes.index', ['ordenes' => $ordenes, 'tecnicos' => Tecnico::where('activo', true)->get()]);
    }

    public function create(Request $request)
    {
        $maquina = $request->filled('maquina_id') ? Maquina::with('cliente')->find($request->maquina_id) : null;

        return view('ordenes.create', [
            'maquina' => $maquina,
            'maquinas' => $maquina ? collect() : Maquina::with('cliente')->where('activo', true)->orderBy('marca')->get(),
            'tecnicos' => Tecnico::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'maquina_id' => 'required|exists:maquinas,id',
            'tecnico_id' => 'nullable|exists:tecnicos,id',
            'tipo' => ['required', Rule::in(array_keys(OrdenServicio::TIPOS))],
            'prioridad' => 'required|in:baja,normal,alta',
            'fecha_ingreso' => 'required|date',
            'fecha_estimada' => 'nullable|date|after_or_equal:fecha_ingreso',
            'falla_reportada' => 'required|string|max:2000',
            'accesorios_recibidos' => 'nullable|string|max:1000',
        ]);
        $orden = $this->servicio->crear(Maquina::findOrFail($d['maquina_id']), collect($d)->except('maquina_id')->all());

        return redirect()->route('ordenes.show', $orden)->with('ok', "Orden {$orden->numero} creada. Código de consulta del cliente: {$orden->codigo_consulta}");
    }

    public function show(OrdenServicio $orden)
    {
        $orden->load('cliente', 'maquina', 'tecnico', 'listaPrecio', 'trabajos.tecnico', 'repuestos.producto', 'pagos', 'eventos.user', 'ordenOriginal', 'fotos');

        return view('ordenes.show', [
            'orden' => $orden,
            'servicios' => Servicio::where('activo', true)->orderBy('nombre')->get(),
            'tecnicos' => Tecnico::where('activo', true)->orderBy('nombre')->get(),
            'historial' => OrdenServicio::where('maquina_id', $orden->maquina_id)->whereKeyNot($orden->id)->latest('id')->limit(5)->get(),
        ]);
    }

    public function edit(OrdenServicio $orden)
    {
        return view('ordenes.edit', ['orden' => $orden, 'tecnicos' => Tecnico::where('activo', true)->orderBy('nombre')->get()]);
    }

    public function update(Request $request, OrdenServicio $orden)
    {
        $d = $request->validate([
            'tecnico_id' => 'nullable|exists:tecnicos,id',
            'tipo' => ['required', Rule::in(array_keys(OrdenServicio::TIPOS))],
            'prioridad' => 'required|in:baja,normal,alta',
            'fecha_estimada' => 'nullable|date',
            'falla_reportada' => 'required|string|max:2000',
            'accesorios_recibidos' => 'nullable|string|max:1000',
            'diagnostico' => 'nullable|string|max:5000',
            'trabajo_realizado' => 'nullable|string|max:5000',
            'recomendaciones' => 'nullable|string|max:2000',
            'descuento' => 'nullable|numeric|min:0',
            'garantia_dias' => 'required|integer|min:0|max:365',
        ]);
        $d['descuento'] = (float) ($d['descuento'] ?? 0);
        if (! $orden->abierta) {
            // Orden cerrada: solo se corrigen textos; nada que altere lo ya cobrado o la garantía otorgada
            $d = array_intersect_key($d, array_flip(['diagnostico', 'trabajo_realizado', 'recomendaciones', 'accesorios_recibidos']));
        }
        $orden->fill($d);
        $cambios = array_keys($orden->getDirty());
        $orden->save();
        if ($orden->abierta) {
            $this->servicio->recalcular($orden);
        }
        if ($cambios) {
            $this->servicio->evento($orden, 'nota', 'Datos actualizados: '.implode(', ', str_replace('_', ' ', $cambios)).'.');
        }

        return redirect()->route('ordenes.show', $orden)->with('ok', 'Orden actualizada.');
    }

    public function estado(Request $request, OrdenServicio $orden)
    {
        $d = $request->validate(['estado' => ['required', Rule::in(array_keys(OrdenServicio::ESTADOS))], 'nota' => 'nullable|string|max:1000']);
        abort_if($d['estado'] === 'cancelada' && $request->user()->rol === 'tecnico', 403, 'Solo el vendedor o el administrador pueden cancelar una orden.');
        $this->servicio->cambiarEstado($orden, $d['estado'], $d['nota'] ?? null);

        return back()->with('ok', 'Estado actualizado a: '.OrdenServicio::ESTADOS[$d['estado']].'.');
    }

    public function nota(Request $request, OrdenServicio $orden)
    {
        $d = $request->validate(['detalle' => 'required|string|max:2000']);
        $this->servicio->evento($orden, 'nota', $d['detalle']);

        return back()->with('ok', 'Nota agregada a la bitácora.');
    }

    public function agregarRepuesto(Request $request, OrdenServicio $orden)
    {
        $d = $request->validate(['producto_id' => 'required|exists:productos,id', 'cantidad' => 'required|numeric|min:0.01', 'precio_unitario' => 'nullable|numeric|min:0']);
        $this->servicio->agregarRepuesto($orden, Producto::findOrFail($d['producto_id']), (float) $d['cantidad'],
            isset($d['precio_unitario']) ? (float) $d['precio_unitario'] : null);

        return back()->with('ok', 'Repuesto agregado y descontado del inventario.');
    }

    public function quitarRepuesto(OrdenServicio $orden, OrdenRepuesto $repuesto)
    {
        abort_unless($repuesto->orden_servicio_id === $orden->id, 404);
        $this->servicio->quitarRepuesto($orden, $repuesto);

        return back()->with('ok', 'Repuesto devuelto al inventario.');
    }

    public function agregarTrabajo(Request $request, OrdenServicio $orden)
    {
        $d = $request->validate([
            'servicio_id' => 'nullable|exists:servicios,id',
            'tecnico_id' => 'nullable|exists:tecnicos,id',
            'descripcion' => 'nullable|string|max:255|required_without:servicio_id',
            'cantidad' => 'nullable|numeric|min:0.1',
            'valor_unitario' => 'nullable|numeric|min:0|required_without:servicio_id',
        ]);
        $this->servicio->agregarTrabajo($orden, $d + ['descripcion' => null]);

        return back()->with('ok', 'Mano de obra agregada.');
    }

    public function quitarTrabajo(OrdenServicio $orden, OrdenTrabajo $trabajo)
    {
        abort_unless($trabajo->orden_servicio_id === $orden->id, 404);
        $this->servicio->quitarTrabajo($orden, $trabajo);

        return back()->with('ok', 'Mano de obra retirada.');
    }

    public function pago(Request $request, OrdenServicio $orden)
    {
        $d = $request->validate(['monto' => 'required|numeric|min:1', 'metodo' => ['required', Rule::in(array_keys(Pago::METODOS))], 'referencia' => 'nullable|string|max:80']);
        $this->servicio->registrarPago($orden, (float) $d['monto'], $d['metodo'], $d['referencia'] ?? null);

        return back()->with('ok', 'Abono registrado.');
    }

    public function imprimir(Request $request, OrdenServicio $orden)
    {
        return view($this->formatoPos($request) ? 'ordenes.imprimir-pos' : 'ordenes.imprimir', ['orden' => $orden->load('cliente', 'maquina', 'tecnico', 'trabajos', 'repuestos', 'pagos')]);
    }
}
