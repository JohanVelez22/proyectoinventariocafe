<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Compra;
use App\Models\CompraItem;
use App\Models\Configuracion;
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
        return view('compras.show', [
            'compra' => $compra->load('proveedor', 'items.producto', 'items.categoria', 'pagos.user', 'user'),
            'categorias' => Categoria::where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
            // Para calcular en pantalla el costo al inventario y el precio sugerido, con la misma regla del Excel
            'regla' => [
                'ivaComoCosto' => (bool) Configuracion::valor('iva_como_costo'),
                'umbral' => Configuracion::num('umbral_costo_alto'),
                'factor' => Configuracion::num('factor_ganancia') * Configuracion::num('factor_gastos'),
                'factorAlto' => Configuracion::num('factor_ganancia_alto') * Configuracion::num('factor_gastos_alto'),
                'redondeo' => max(1, (int) Configuracion::num('redondeo')),
            ],
        ]);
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
            'categoria_id' => 'nullable|exists:categorias,id',
            'cantidad' => 'required|numeric|min:0.01',
            // Se escribe el costo unitario o el valor total de la línea (como viene en la factura)
            'costo_unitario' => 'required_without:valor_total|nullable|numeric|min:0',
            'valor_total' => 'required_without:costo_unitario|nullable|numeric|min:0',
            'precio_venta' => 'nullable|numeric|min:0',
        ], ['costo_unitario.required_without' => 'Escriba el costo unitario o el valor total de la línea.',
            'valor_total.required_without' => 'Escriba el costo unitario o el valor total de la línea.']);

        $cantidad = (float) $d['cantidad'];
        $total = isset($d['valor_total']) && $d['valor_total'] !== null ? round((float) $d['valor_total'], 2) : round($cantidad * (float) $d['costo_unitario'], 2);
        $unitario = isset($d['valor_total']) && $d['valor_total'] !== null ? round($total / $cantidad, 2) : round((float) $d['costo_unitario'], 2);
        $precioVenta = ! empty($d['precio_venta']) ? round((float) $d['precio_venta'], 2) : null;

        $producto = ! empty($d['producto_id']) ? Producto::find($d['producto_id']) : Producto::where('codigo', trim((string) $d['codigo']))->first();
        $codigo = $producto?->codigo ?? trim((string) $d['codigo']);

        // El mismo artículo al mismo costo se suma a la línea que ya está (no se duplica)
        $igual = $compra->items()->where('codigo', $codigo)->where('costo_unitario', $unitario)->first();
        if ($igual) {
            $igual->update(['cantidad' => $igual->cantidad + $cantidad, 'total' => round($igual->total + $total, 2),
                'precio_venta' => $precioVenta ?? $igual->precio_venta]);
            $mensaje = "Se sumaron {$cantidad} u a la línea de {$codigo}.";
        } else {
            $compra->items()->create([
                'producto_id' => $producto?->id,
                'codigo' => $codigo,
                'descripcion' => $producto?->descripcion ?? $d['descripcion'],
                'categoria_id' => $producto ? null : ($d['categoria_id'] ?? null),
                'cantidad' => $cantidad,
                'costo_unitario' => $unitario,
                'total' => $total,
                'precio_venta' => $precioVenta,
            ]);
            $mensaje = $producto ? 'Artículo agregado.' : "Artículo nuevo {$codigo} agregado: se crea en el inventario al recibir la compra.";
        }
        $this->compras->recalcular($compra);

        return back()->with('ok', $mensaje);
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
