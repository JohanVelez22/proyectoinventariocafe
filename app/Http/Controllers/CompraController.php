<?php

namespace App\Http\Controllers;

use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\CompraService;
use App\Support\Consecutivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CompraController extends Controller
{
    public function __construct(private CompraService $compras) {}

    public function index(Request $request)
    {
        $compras = Compra::with('proveedor', 'pagos')->withCount('items')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('numero', 'like', "%$t%")->orWhere('factura_proveedor', 'like', "%$t%")
                ->orWhereHas('proveedor', fn ($p) => $p->where('nombre', 'like', "%$t%"))))
            ->when($request->estado, fn ($q, $e) => $q->where('estado', $e))
            ->latest('fecha')->latest('id')->paginate(25)->withQueryString();

        return view('compras.index', compact('compras'));
    }

    public function create()
    {
        return view('compras.form', [
            'compra' => new Compra(['fecha' => now(), 'forma_pago' => 'contado', 'metodo' => 'efectivo', 'iva_pct' => 19]),
            'proveedores' => Proveedor::where('activo', true)->orderByRaw("CASE tipo WHEN 'nacional' THEN 0 ELSE 1 END")->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $compra = DB::transaction(fn () => Compra::create($this->validar($request) + [
            'numero' => Consecutivo::siguiente('compra'), 'user_id' => $request->user()->id,
        ]));

        return redirect()->route('compras.show', $compra)->with('ok', 'Compra creada. Agregue los productos.');
    }

    public function show(Compra $compra)
    {
        return view('compras.show', ['compra' => $compra->load('proveedor', 'items.producto', 'pagos.user', 'user')]);
    }

    public function edit(Compra $compra)
    {
        if ($compra->estado !== 'borrador') {
            return redirect()->route('compras.show', $compra)->withErrors(['estado' => 'Esta compra ya fue recibida o anulada: solo se edita una compra en borrador.']);
        }

        return view('compras.form', ['compra' => $compra, 'proveedores' => Proveedor::where('activo', true)->orderBy('nombre')->get()]);
    }

    public function update(Request $request, Compra $compra)
    {
        abort_unless($compra->estado === 'borrador', 403);
        $compra->update($this->validar($request));
        $this->compras->recalcular($compra);

        return redirect()->route('compras.show', $compra)->with('ok', 'Compra actualizada.');
    }

    public function agregarItem(Request $request, Compra $compra)
    {
        abort_unless($compra->estado === 'borrador', 403);
        $d = $request->validate([
            'producto_id' => 'nullable|exists:productos,id',
            'codigo' => 'required_without:producto_id|nullable|string|max:40',
            'descripcion' => 'required_without:producto_id|nullable|string|max:255',
            'cantidad' => 'required|numeric|min:0.01',
            'costo_unitario' => 'required|numeric|min:0',
        ]);
        $producto = ! empty($d['producto_id']) ? Producto::find($d['producto_id']) : Producto::where('codigo', $d['codigo'])->first();
        $compra->items()->create([
            'producto_id' => $producto?->id,
            'codigo' => $producto?->codigo ?? $d['codigo'],
            'descripcion' => $producto?->descripcion ?? $d['descripcion'],
            'cantidad' => $d['cantidad'],
            'costo_unitario' => $d['costo_unitario'],
            'total' => round($d['cantidad'] * $d['costo_unitario'], 2),
        ]);
        $this->compras->recalcular($compra);

        return back()->with('ok', 'Producto agregado.');
    }

    public function quitarItem(Compra $compra, CompraItem $item)
    {
        abort_unless($compra->estado === 'borrador' && $item->compra_id === $compra->id, 403);
        $item->delete();
        $this->compras->recalcular($compra);

        return back()->with('ok', 'Producto quitado.');
    }

    public function recibir(Compra $compra)
    {
        $this->compras->recibir($compra);

        return back()->with('ok', 'Compra recibida: el stock entró al inventario'.($compra->forma_pago === 'contado' ? ' y el pago salió de caja.' : '; queda como cuenta por pagar.'));
    }

    public function pagar(Request $request, Compra $compra)
    {
        $d = $request->validate(['monto' => 'required|numeric|min:1', 'metodo' => ['required', Rule::in(array_keys(Pago::METODOS))]]);
        $this->compras->pagar($compra, (float) $d['monto'], $d['metodo']);

        return back()->with('ok', 'Pago al proveedor registrado.');
    }

    public function anular(Request $request, Compra $compra)
    {
        $d = $request->validate(['motivo' => 'required|string|max:255']);
        $this->compras->anular($compra, $d['motivo']);

        return back()->with('ok', 'Compra anulada.');
    }

    private function validar(Request $request): array
    {
        $d = $request->validate([
            'proveedor_id' => 'required|exists:proveedores,id',
            'factura_proveedor' => 'nullable|string|max:40',
            'fecha' => 'required|date|before_or_equal:today',
            'forma_pago' => 'required|in:contado,credito',
            'metodo' => ['required', Rule::in(array_keys(Pago::METODOS))],
            'iva_pct' => 'required|numeric|in:0,5,19',
            'notas' => 'nullable|string|max:1000',
        ]);

        return $d + ['actualizar_precios' => $request->boolean('actualizar_precios')];
    }
}
