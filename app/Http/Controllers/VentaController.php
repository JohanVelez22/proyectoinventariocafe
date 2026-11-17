<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\ListaPrecio;
use App\Models\Pago;
use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VentaController extends Controller
{
    public function index(Request $request)
    {
        $ventas = Venta::with('cliente', 'pagos', 'listaPrecio')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('numero', 'like', "%$t%")
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%$t%"))))
            ->when($request->desde, fn ($q, $d) => $q->whereDate('fecha', '>=', $d))
            ->when($request->hasta, fn ($q, $d) => $q->whereDate('fecha', '<=', $d))
            ->latest('id')->paginate(25)->withQueryString();

        return view('ventas.index', compact('ventas'));
    }

    public function create(Request $request)
    {
        $clientes = Cliente::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'documento', 'lista_precio_id', 'tipo']);
        $mostrador = $clientes->firstWhere('documento', '222222222222');

        return view('ventas.create', [
            'clientes' => $clientes,
            'listas' => ListaPrecio::activas()->get(),
            'clienteId' => $request->integer('cliente_id') ?: $mostrador?->id,
        ]);
    }

    public function store(Request $request, VentaService $servicio)
    {
        $d = $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'lista_precio_id' => 'required|exists:listas_precio,id',
            'items' => 'required|array|min:1',
            'items.*.producto_id' => 'required|exists:productos,id',
            'items.*.cantidad' => 'required|numeric|min:0.01',
            'items.*.precio_unitario' => 'required|numeric|min:0',
            'descuento' => 'nullable|numeric|min:0',
            'pago_monto' => 'nullable|numeric|min:0',
            'pago_metodo' => ['nullable', Rule::in(array_keys(Pago::METODOS))],
            'notas' => 'nullable|string|max:1000',
        ], ['items.required' => 'Agregue al menos un producto.']);

        $venta = $servicio->crear(
            Cliente::findOrFail($d['cliente_id']),
            $d['items'],
            (float) ($d['descuento'] ?? 0),
            ['monto' => $d['pago_monto'] ?? 0, 'metodo' => $d['pago_metodo'] ?? 'efectivo'],
            $d['notas'] ?? null,
            ListaPrecio::findOrFail($d['lista_precio_id']),
        );

        return redirect()->route('ventas.show', $venta)->with('ok', "Venta {$venta->numero} registrada.");
    }

    public function show(Venta $venta)
    {
        return view('ventas.show', ['venta' => $venta->load('cliente', 'items.producto', 'pagos', 'listaPrecio', 'user')]);
    }

    public function pago(Request $request, Venta $venta, VentaService $servicio)
    {
        $d = $request->validate(['monto' => 'required|numeric|min:1', 'metodo' => ['required', Rule::in(array_keys(Pago::METODOS))], 'referencia' => 'nullable|string|max:80']);
        $servicio->registrarPago($venta, (float) $d['monto'], $d['metodo'], $d['referencia'] ?? null);

        return back()->with('ok', 'Pago registrado.');
    }

    public function anular(Request $request, Venta $venta, VentaService $servicio)
    {
        abort_unless($request->user()->rol === 'admin', 403, 'Solo el administrador anula ventas.');
        $d = $request->validate(['motivo' => 'required|string|max:255']);
        $servicio->anular($venta->load('items.producto'), $d['motivo']);

        return back()->with('ok', 'Venta anulada; el stock volvió al inventario.');
    }

    public function imprimir(Request $request, Venta $venta)
    {
        $vista = $this->formatoPos($request) ? 'ventas.imprimir-pos' : 'ventas.imprimir';

        return view($vista, ['venta' => $venta->load('cliente', 'items.producto', 'pagos')]);
    }
}
