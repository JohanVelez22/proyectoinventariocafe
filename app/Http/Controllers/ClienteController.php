<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\ListaPrecio;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $clientes = Cliente::with('listaPrecio')->withCount('maquinas')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('nombre', 'like', "%$t%")
                ->orWhere('documento', 'like', "%$t%")->orWhere('telefono', 'like', "%$t%")))
            ->when($request->tipo, fn ($q, $t) => $q->where('tipo', $t))
            ->orderByDesc('activo')->orderBy('nombre')->paginate(25)->withQueryString();

        return view('clientes.index', compact('clientes'));
    }

    public function create()
    {
        return view('clientes.form', ['cliente' => new Cliente(['tipo' => 'usuario_final', 'tipo_documento' => 'CC']), 'listas' => ListaPrecio::activas()->get()]);
    }

    public function store(Request $request)
    {
        $cliente = Cliente::create($this->validar($request));
        // Volver a la pantalla que pidió crear el cliente (solo rutas internas, evita redirecciones abiertas)
        if ($request->filled('volver') && str_starts_with($request->volver, '/') && ! str_starts_with($request->volver, '//')) {
            return redirect($request->volver.(str_contains($request->volver, '?') ? '&' : '?').'cliente_id='.$cliente->id)->with('ok', 'Cliente creado.');
        }

        return redirect()->route('clientes.show', $cliente)->with('ok', 'Cliente creado.');
    }

    public function show(Cliente $cliente)
    {
        $cliente->load(['listaPrecio', 'maquinas', 'ventas' => fn ($q) => $q->latest('id')->limit(15),
            'ordenes' => fn ($q) => $q->with('maquina')->latest('id')->limit(15)]);

        // Saldo pendiente (todas las ventas y órdenes, no solo las 15 recientes): lo mismo que muestra Cartera
        $saldo = $cliente->ventas()->with('pagos')->where('estado', '!=', 'anulada')->get()->sum('saldo')
            + $cliente->ordenes()->with('pagos')->where('estado', 'entregada')->get()->sum('saldo');
        $enTaller = $cliente->ordenes()->with('pagos')->whereNotIn('estado', ['entregada', 'cancelada'])->get()->sum('saldo');

        return view('clientes.show', compact('cliente', 'saldo', 'enTaller'));
    }

    public function edit(Cliente $cliente)
    {
        return view('clientes.form', ['cliente' => $cliente, 'listas' => ListaPrecio::activas()->get()]);
    }

    public function update(Request $request, Cliente $cliente)
    {
        $cliente->update($this->validar($request, $cliente));

        return redirect()->route('clientes.show', $cliente)->with('ok', 'Cliente actualizado.');
    }

    private function validar(Request $request, ?Cliente $cliente = null): array
    {
        $datos = $request->validate([
            'tipo' => ['required', Rule::in(array_keys(Cliente::TIPOS))],
            'tipo_documento' => 'required|in:CC,NIT,CE,PAS',
            'documento' => ['nullable', 'string', 'max:30', Rule::unique('clientes')->ignore($cliente)],
            'nombre' => 'required|string|max:150',
            'contacto' => 'nullable|string|max:100',
            'telefono' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:120',
            'direccion' => 'nullable|string|max:200',
            'ciudad' => 'nullable|string|max:80',
            'lista_precio_id' => 'nullable|exists:listas_precio,id',
            'notas' => 'nullable|string|max:2000',
        ]);
        // Si no se eligió lista, se asigna la que corresponde al tipo de cliente
        $datos['lista_precio_id'] ??= ListaPrecio::where('codigo', Cliente::LISTA_POR_TIPO[$datos['tipo']])->value('id');
        $datos['activo'] = $request->boolean('activo', true);

        return $datos;
    }
}
