<?php

namespace App\Http\Controllers;

use App\Services\ActualizacionService;
use App\Support\Auditoria;
use RuntimeException;

class SistemaController extends Controller
{
    public function __construct(private ActualizacionService $actualizacion) {}

    public function index()
    {
        return view('sistema.index', [
            'version' => $this->actualizacion->version(),
            'registro' => $this->actualizacion->registro(),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
        ]);
    }

    public function buscar()
    {
        try {
            $r = $this->actualizacion->buscar();
        } catch (RuntimeException $e) {
            return back()->withErrors(['actualizacion' => $e->getMessage()]);
        }

        return back()->with('ok', $r['pendientes'] ? count($r['pendientes']).' cambio(s) disponible(s).' : 'El sistema ya está en la última versión.')
            ->with('pendientes', $r['pendientes']);
    }

    public function actualizar()
    {
        $this->actualizacion->lanzarEnSegundoPlano();
        Auditoria::registrar('sistema', 'sistema', 'Inició la actualización desde GitHub');

        return back()->with('ok', 'Actualización iniciada. Siga el avance en el registro.');
    }

    public function registro()
    {
        return response()->json(['texto' => $this->actualizacion->registro()]);
    }
}
