<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use Illuminate\Http\Request;

abstract class Controller
{
    /** ¿Imprimir en tirilla POS 80 mm? (?formato=pos|estandar; si no viene, el predeterminado de Configuración) */
    protected function formatoPos(Request $request): bool
    {
        return ($request->query('formato') ?: Configuracion::valor('formato_impresion')) === 'pos';
    }
}
