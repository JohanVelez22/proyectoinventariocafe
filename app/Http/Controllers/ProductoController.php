<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\ImportacionItem;
use App\Models\ListaPrecio;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\InventarioService;
use App\Services\PrecioService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $productos = Producto::with('categoria', 'precios')
            ->buscar($request->q)
            ->when($request->categoria, fn ($q, $c) => $q->where('categoria_id', $c))
            ->when($request->estado === 'bajo', fn ($q) => $q->stockBajo())
            ->when($request->estado === 'agotado', fn ($q) => $q->where('stock', '<=', 0))
            ->when($request->estado === 'inactivo', fn ($q) => $q->where('activo', false), fn ($q) => $q->where('activo', true))
            ->orderBy($request->orden === 'stock' ? 'stock' : 'descripcion')
            ->paginate(40)->withQueryString();

        return view('productos.index', [
            'productos' => $productos,
            'categorias' => Categoria::orderBy('nombre')->get(),
            'listas' => ListaPrecio::activas()->get(),
        ]);
    }

    public function show(Producto $producto)
    {
        $producto->load('categoria', 'proveedor', 'precios');

        return view('productos.show', [
            'producto' => $producto,
            'listas' => ListaPrecio::activas()->get(),
            'movimientos' => $producto->movimientos()->with('referencia', 'user')->paginate(25),
            'compras' => $producto->hasMany(ImportacionItem::class)->with('importacion')->latest('id')->limit(10)->get(),
        ]);
    }

    public function create()
    {
        return view('productos.form', $this->datosForm(new Producto(['unidad' => 'UND', 'stock_minimo' => 1])));
    }

    public function store(Request $request, InventarioService $inventario)
    {
        $datos = $this->validar($request);
        $stockInicial = (float) $request->input('stock_inicial', 0);

        $producto = DB::transaction(function () use ($datos, $request, $stockInicial, $inventario) {
            $producto = Producto::create($datos);
            $this->guardarPreciosManuales($producto, $request);
            if ($stockInicial > 0) {
                $inventario->entrada($producto, $stockInicial, (float) $request->input('costo_inicial', 0), 'inventario_inicial', null, 'Inventario inicial');
                $producto->update(['ultimo_costo' => (float) $request->input('costo_inicial', 0)]);
            }

            return $producto;
        });

        return redirect()->route('productos.show', $producto)->with('ok', 'Producto creado.');
    }

    public function edit(Producto $producto)
    {
        return view('productos.form', $this->datosForm($producto->load('precios')));
    }

    public function update(Request $request, Producto $producto)
    {
        DB::transaction(function () use ($request, $producto) {
            $producto->update($this->validar($request, $producto));
            $this->guardarPreciosManuales($producto, $request);
        });

        return redirect()->route('productos.show', $producto)->with('ok', 'Producto actualizado.');
    }

    /** Ajuste de inventario (conteo físico, daño, pérdida) con motivo obligatorio. */
    public function ajuste(Request $request, Producto $producto, InventarioService $inventario)
    {
        $datos = $request->validate([
            'tipo' => 'required|in:ajuste_entrada,ajuste_salida',
            'cantidad' => 'required|numeric|min:0.01',
            'motivo' => 'required|string|max:255',
        ]);
        DB::transaction(function () use ($datos, $producto, $inventario) {
            if ($datos['tipo'] === 'ajuste_entrada') {
                $inventario->entrada($producto, (float) $datos['cantidad'], 0, 'ajuste_entrada', null, $datos['motivo']);
            } else {
                $inventario->salida($producto, (float) $datos['cantidad'], 'ajuste_salida', null, $datos['motivo']);
            }
        });

        return back()->with('ok', 'Ajuste registrado en el kardex.');
    }

    /** Exporta el inventario con precios por lista en CSV (abre directo en Excel). */
    public function exportar(PrecioService $precios)
    {
        $listas = ListaPrecio::activas()->get();

        return response()->streamDownload(function () use ($listas, $precios) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_merge(['Código', 'Descripción', 'Categoría', 'Stock', 'Mínimo', 'Costo promedio', 'Valor inventario'],
                $listas->pluck('nombre')->all()), ';');
            Producto::activos()->with('categoria', 'precios')->orderBy('descripcion')->chunk(200, function ($ps) use ($out, $listas, $precios) {
                foreach ($ps as $p) {
                    fputcsv($out, array_merge([$p->codigo, $p->descripcion, $p->categoria?->nombre, $p->stock, $p->stock_minimo,
                        round($p->costo_promedio), round($p->stock * $p->costo_promedio)],
                        $listas->map(fn ($l) => $precios->precio($p, $l))->all()), ';');
                }
            });
            fclose($out);
        }, 'inventario_'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function datosForm(Producto $producto): array
    {
        return [
            'producto' => $producto,
            'categorias' => Categoria::orderBy('nombre')->get(),
            'proveedores' => Proveedor::where('activo', true)->orderBy('nombre')->get(),
            'listas' => ListaPrecio::activas()->get(),
        ];
    }

    private function guardarPreciosManuales(Producto $producto, Request $request): void
    {
        foreach ((array) $request->input('precios', []) as $listaId => $precio) {
            if ($precio === null || $precio === '') {
                $producto->precios()->where('lista_precio_id', $listaId)->delete();
            } else {
                $producto->precios()->updateOrCreate(['lista_precio_id' => $listaId], ['precio' => (float) $precio]);
            }
        }
    }

    private function validar(Request $request, ?Producto $producto = null): array
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'max:40', Rule::unique('productos')->ignore($producto)],
            'descripcion' => 'required|string|max:255',
            'categoria_id' => 'nullable|exists:categorias,id',
            'nueva_categoria' => 'nullable|string|max:80',
            'proveedor_id' => 'nullable|exists:proveedores,id',
            'marca_compatible' => 'nullable|string|max:150',
            'unidad' => 'required|string|max:10',
            'ubicacion' => 'nullable|string|max:40',
            'peso_g' => 'nullable|integer|min:0',
            'stock_minimo' => 'required|numeric|min:0',
            'precio_publico' => 'nullable|numeric|min:0',
            'precio_sugerido' => 'nullable|numeric|min:0',
            'precio_maximo' => 'nullable|numeric|min:0',
            'precios.*' => 'nullable|numeric|min:0',
        ]);
        if (! empty($datos['nueva_categoria'])) {
            $datos['categoria_id'] = Categoria::firstOrCreate(['nombre' => trim($datos['nueva_categoria'])])->id;
        }
        unset($datos['nueva_categoria'], $datos['precios']);
        $datos['precio_publico'] = (float) ($datos['precio_publico'] ?? 0);
        $datos['es_servicio'] = $request->boolean('es_servicio');
        $datos['activo'] = $request->boolean('activo', true);

        return $datos;
    }
}
