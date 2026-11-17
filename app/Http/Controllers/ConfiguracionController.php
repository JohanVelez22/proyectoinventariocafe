<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\ListaPrecio;
use Illuminate\Http\Request;

class ConfiguracionController extends Controller
{
    public function index()
    {
        $config = collect(Configuracion::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => Configuracion::valor($k)]);

        return view('configuracion.index', ['config' => $config, 'listas' => ListaPrecio::orderBy('orden')->get()]);
    }

    public function guardar(Request $request)
    {
        $datos = $request->validate([
            'empresa_nombre' => 'required|string|max:150',
            'empresa_nit' => 'nullable|string|max:30',
            'empresa_direccion' => 'nullable|string|max:200',
            'empresa_telefono' => 'nullable|string|max:40',
            'trm_eur' => 'required|numeric|min:1',
            'trm_usd' => 'required|numeric|min:1',
            'arancel_pct' => 'required|numeric|min:0|max:100',
            'iva_pct' => 'required|numeric|min:0|max:100',
            'umbral_costo_alto' => 'required|numeric|min:0',
            'factor_ganancia' => 'required|numeric|min:1|max:10',
            'factor_gastos' => 'required|numeric|min:1|max:10',
            'factor_ganancia_alto' => 'required|numeric|min:1|max:10',
            'factor_gastos_alto' => 'required|numeric|min:1|max:10',
            'redondeo' => 'required|integer|in:1,10,50,100,500,1000',
            'garantia_dias' => 'required|integer|min:0|max:365',
            'formato_impresion' => 'required|in:estandar,pos',
        ]);
        $datos['iva_como_costo'] = $request->boolean('iva_como_costo') ? '1' : '0';
        Configuracion::guardar($datos);

        return back()->with('ok', 'Configuración guardada.');
    }

    public function listas(Request $request)
    {
        $request->validate([
            'listas' => 'required|array',
            'listas.*.nombre' => 'required|string|max:80',
            'listas.*.ajuste_pct' => 'required|numeric|min:-90|max:200',
            'listas.*.margen_minimo_pct' => 'required|numeric|min:0|max:500',
        ]);
        foreach ($request->listas as $id => $l) {
            ListaPrecio::whereKey($id)->update([
                'nombre' => $l['nombre'], 'ajuste_pct' => $l['ajuste_pct'], 'margen_minimo_pct' => $l['margen_minimo_pct'],
            ]);
        }

        return back()->with('ok', 'Listas de precio actualizadas.');
    }
}
