<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Maquina;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaquinaController extends Controller
{
    public function index(Request $request)
    {
        $maquinas = Maquina::with('cliente')->withCount('ordenes')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('marca', 'like', "%$t%")
                ->orWhere('modelo', 'like', "%$t%")->orWhere('serie', 'like', "%$t%")
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%$t%"))))
            ->when($request->preventivo, fn ($q) => $q->whereNotNull('proximo_mantenimiento')
                ->whereDate('proximo_mantenimiento', '<=', now()->addDays(30)->toDateString())->orderBy('proximo_mantenimiento'))
            ->orderBy('marca')->paginate(25)->withQueryString();

        return view('maquinas.index', compact('maquinas'));
    }

    public function create(Request $request)
    {
        return view('maquinas.form', [
            'maquina' => new Maquina(['cliente_id' => $request->integer('cliente_id') ?: null, 'tipo' => 'espresso']),
            'clientes' => Cliente::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $maquina = Maquina::create($this->validar($request));
        if ($request->boolean('crear_orden')) {
            return redirect()->route('ordenes.create', ['maquina_id' => $maquina->id]);
        }

        return redirect()->route('maquinas.show', $maquina)->with('ok', 'Máquina registrada.');
    }

    /** Hoja de vida de la máquina: todas las órdenes con su trabajo, repuestos y bitácora. */
    public function show(Maquina $maquina)
    {
        $maquina->load(['cliente', 'fotos', 'ordenes' => fn ($q) => $q->with('tecnico', 'trabajos', 'repuestos', 'eventos.user', 'fotos')]);
        $resumen = [
            'ordenes' => $maquina->ordenes->count(),
            'invertido' => $maquina->ordenes->where('estado', 'entregada')->sum('total'),
            'repuestos' => $maquina->ordenes->flatMap->repuestos->groupBy('descripcion')
                ->map(fn ($g) => $g->sum('cantidad'))->sortDesc()->take(8),
        ];

        return view('maquinas.show', compact('maquina', 'resumen'));
    }

    public function edit(Maquina $maquina)
    {
        return view('maquinas.form', ['maquina' => $maquina, 'clientes' => Cliente::where('activo', true)->orderBy('nombre')->get()]);
    }

    public function update(Request $request, Maquina $maquina)
    {
        $maquina->update($this->validar($request));

        return redirect()->route('maquinas.show', $maquina)->with('ok', 'Máquina actualizada.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'tipo' => ['required', Rule::in(array_keys(Maquina::TIPOS))],
            'marca' => 'required|string|max:60',
            'modelo' => 'nullable|string|max:80',
            'serie' => 'nullable|string|max:80',
            'grupos' => 'nullable|integer|min:0|max:6',
            'voltaje' => 'nullable|string|max:20',
            'fecha_compra' => 'nullable|date',
            'ubicacion' => 'nullable|string|max:150',
            'proximo_mantenimiento' => 'nullable|date',
            'notas' => 'nullable|string|max:2000',
        ]) + ['activo' => $request->boolean('activo', true)];
    }
}
