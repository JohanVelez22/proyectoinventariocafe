<?php

namespace App\Http\Controllers;

use App\Models\OrdenServicio;
use Illuminate\Http\Request;

/** Consulta pública: el cliente ve el estado de su máquina con el código impreso en su orden. */
class ConsultaController extends Controller
{
    public function form()
    {
        return view('consulta', ['orden' => null]);
    }

    public function buscar(Request $request)
    {
        $codigo = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->input('codigo')));
        $orden = OrdenServicio::with('maquina', 'eventos')->where('codigo_consulta', $codigo)->first();

        return view('consulta', ['orden' => $orden, 'buscado' => true]);
    }
}
