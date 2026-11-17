<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\Importacion;
use App\Models\ImportacionItem;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Services\CosteoImportacion;
use App\Services\ImportacionService;
use App\Support\Consecutivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ImportacionController extends Controller
{
    public function index()
    {
        $importaciones = Importacion::with('proveedor')->withCount('items')->withSum('items as unidades', 'cantidad')
            ->latest('fecha')->latest('id')->paginate(20);

        return view('importaciones.index', compact('importaciones'));
    }

    public function create()
    {
        return view('importaciones.form', [
            'importacion' => new Importacion([
                'fecha' => now(), 'moneda' => 'EUR', 'trm' => Configuracion::num('trm_eur'),
                'arancel_pct' => Configuracion::num('arancel_pct'), 'iva_pct' => Configuracion::num('iva_pct'),
                'iva_como_costo' => (bool) Configuracion::valor('iva_como_costo'), 'metodo_flete' => 'prorrateo_peso',
                'actualizar_precios' => true,
            ]),
            'proveedores' => Proveedor::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $imp = DB::transaction(fn () => Importacion::create($this->validar($request) + [
            'numero' => Consecutivo::siguiente('importacion'),
            'user_id' => $request->user()->id,
        ]));

        return redirect()->route('importaciones.show', $imp)->with('ok', 'Importación creada. Agregue las líneas de la factura.');
    }

    public function show(Importacion $importacion, CosteoImportacion $costeo)
    {
        $importacion->load('proveedor', 'items.producto', 'user');
        $calc = $costeo->paraImportacion($importacion);

        return view('importaciones.show', ['imp' => $importacion, 'calc' => $calc]);
    }

    public function edit(Importacion $importacion)
    {
        abort_unless($importacion->editable, 403, 'Solo se edita una importación en borrador.');

        return view('importaciones.form', [
            'importacion' => $importacion,
            'proveedores' => Proveedor::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function update(Request $request, Importacion $importacion)
    {
        abort_unless($importacion->editable, 403);
        $importacion->update($this->validar($request));

        return redirect()->route('importaciones.show', $importacion)->with('ok', 'Parámetros actualizados; el costeo se recalculó.');
    }

    public function agregarItem(Request $request, Importacion $importacion)
    {
        abort_unless($importacion->editable, 403);
        $d = $request->validate([
            'codigo' => 'required|string|max:40',
            'descripcion' => 'nullable|string|max:255',
            'cantidad' => 'required|numeric|min:0.01',
            'precio_moneda' => 'required|numeric|min:0',
            'peso_g' => 'nullable|integer|min:0',
        ]);
        $producto = Producto::where('codigo', $d['codigo'])->first();
        if (! $producto && empty($d['descripcion'])) {
            return back()->withErrors(['descripcion' => "El código {$d['codigo']} no existe: escriba la descripción para crearlo."])->withInput();
        }
        $importacion->items()->create($d + [
            'producto_id' => $producto?->id,
            'descripcion' => $d['descripcion'] ?: $producto->descripcion,
            'peso_g' => $d['peso_g'] ?? $producto?->peso_g,
        ]);

        return back()->with('ok', 'Línea agregada.');
    }

    /** Pegar líneas copiadas del Excel o de la factura: código ; descripción ; cantidad ; precio ; peso(g) */
    public function pegar(Request $request, Importacion $importacion)
    {
        abort_unless($importacion->editable, 403);
        $request->validate(['texto' => 'required|string|max:200000']);
        $n = 0;
        $errores = [];
        foreach (preg_split('/\r?\n/', trim($request->texto)) as $i => $fila) {
            $c = array_map('trim', preg_split('/\t|;/', $fila));
            if (count($c) < 4 || ! is_numeric(self::num($c[2])) || ! is_numeric(self::num($c[3]))) {
                $errores[] = 'Fila '.($i + 1).' ignorada: '.mb_strimwidth($fila, 0, 60, '…');

                continue;
            }
            $producto = Producto::where('codigo', $c[0])->first();
            $importacion->items()->create([
                'producto_id' => $producto?->id,
                'codigo' => $c[0],
                'descripcion' => $c[1] ?: ($producto?->descripcion ?? $c[0]),
                'cantidad' => self::num($c[2]),
                'precio_moneda' => self::num($c[3]),
                'peso_g' => isset($c[4]) && $c[4] !== '' ? (int) self::num($c[4]) : $producto?->peso_g,
            ]);
            $n++;
        }

        return back()->with('ok', "$n líneas agregadas.")->withErrors($errores ? ['pegar' => implode(' · ', array_slice($errores, 0, 5))] : []);
    }

    /** Edición masiva de peso, factores, posible venta y máximo (como las columnas editables del Excel). */
    public function actualizarItems(Request $request, Importacion $importacion)
    {
        abort_unless($importacion->editable, 403);
        $request->validate([
            'items.*.cantidad' => 'required|numeric|min:0.01',
            'items.*.precio_moneda' => 'required|numeric|min:0',
            'items.*.peso_g' => 'nullable|integer|min:0',
            'items.*.factor_ganancia' => 'nullable|numeric|min:1|max:10',
            'items.*.factor_gastos' => 'nullable|numeric|min:1|max:10',
            'items.*.precio_sugerido' => 'nullable|numeric|min:0',
            'items.*.precio_maximo' => 'nullable|numeric|min:0',
        ]);
        foreach ((array) $request->items as $id => $d) {
            $importacion->items()->whereKey($id)->update(array_map(fn ($v) => $v === '' ? null : $v, array_intersect_key($d,
                array_flip(['cantidad', 'precio_moneda', 'peso_g', 'factor_ganancia', 'factor_gastos', 'precio_sugerido', 'precio_maximo']))));
        }

        return back()->with('ok', 'Líneas actualizadas; costeo recalculado.');
    }

    public function quitarItem(Importacion $importacion, ImportacionItem $item)
    {
        abort_unless($importacion->editable && $item->importacion_id === $importacion->id, 403);
        $item->delete();

        return back()->with('ok', 'Línea eliminada.');
    }

    public function recibir(Importacion $importacion, ImportacionService $servicio)
    {
        $servicio->recibir($importacion);

        return back()->with('ok', 'Mercancía recibida: stock, costos y precios actualizados.');
    }

    public function anular(Importacion $importacion, ImportacionService $servicio)
    {
        abort_if($importacion->estado === 'anulada', 403);
        $servicio->anular($importacion->load('items.producto'));

        return back()->with('ok', 'Importación anulada.');
    }

    /** Exporta el costeo en CSV con las mismas columnas del Excel. */
    public function exportar(Importacion $importacion, CosteoImportacion $costeo)
    {
        $importacion->load('items');
        $calc = $costeo->paraImportacion($importacion);

        return response()->streamDownload(function () use ($importacion, $calc) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['CANTIDAD', 'CODIGO', 'DESCRIPCION', "VALOR {$importacion->moneda}", 'CONVERSION', 'ARANCELES', 'IVA',
                'PESO (g)', 'ENVIO UNIT', 'SUBTOTAL (COSTO)', 'F. GANANCIA', 'GANANCIA', 'F. GASTOS', 'OTROS GASTOS (PRECIO)',
                'POSIBLE VENTA', 'MAXIMO', 'TOTAL UNIDADES'], ';');
            foreach ($importacion->items as $it) {
                $c = $calc['lineas'][$it->id];
                fputcsv($out, [$it->cantidad, $it->codigo, $it->descripcion, $it->precio_moneda, round($c['valor_cop'], 2),
                    round($c['con_arancel'], 2), round($c['con_iva'], 2), $it->peso_g, round($c['flete_unitario'] + $c['otros_unitario'], 2),
                    round($c['costo_unitario'], 2), $c['factor_ganancia'], round($c['con_ganancia'], 2), $c['factor_gastos'],
                    round($c['precio_calculado'], 2), $it->precio_sugerido, $it->precio_maximo, round($c['total_venta'], 2)], ';');
            }
            fclose($out);
        }, "costeo_{$importacion->numero}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function num(string $v): float
    {
        $v = trim(str_replace(['€', '$', ' '], '', $v));
        // 1.234,56 (formato europeo/colombiano) → 1234.56
        if (str_contains($v, ',')) {
            $v = str_replace(['.', ','], ['', '.'], $v);
        }

        return (float) $v;
    }

    private function validar(Request $request): array
    {
        $d = $request->validate([
            'proveedor_id' => 'required|exists:proveedores,id',
            'factura_proveedor' => 'nullable|string|max:40',
            'fecha' => 'required|date',
            'moneda' => 'required|in:EUR,USD,COP',
            'trm' => 'required|numeric|min:1',
            'arancel_pct' => 'required|numeric|min:0|max:100',
            'iva_pct' => 'required|numeric|min:0|max:100',
            'metodo_flete' => ['required', Rule::in(array_keys(Importacion::METODOS_FLETE))],
            'flete_moneda' => 'nullable|numeric|min:0',
            'otros_costos_cop' => 'nullable|numeric|min:0',
            'tarifa_gramo' => 'nullable|numeric|min:0',
            'fijo_linea_cop' => 'nullable|numeric|min:0',
            'peso_neto_kg' => 'nullable|numeric|min:0',
            'guia' => 'nullable|string|max:60',
            'notas' => 'nullable|string|max:2000',
        ]);
        $d['flete_moneda'] = (float) ($d['flete_moneda'] ?? 0);
        $d['otros_costos_cop'] = (float) ($d['otros_costos_cop'] ?? 0);
        $d['iva_como_costo'] = $request->boolean('iva_como_costo');
        $d['actualizar_precios'] = $request->boolean('actualizar_precios');

        return $d;
    }
}
