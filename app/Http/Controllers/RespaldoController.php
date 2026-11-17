<?php

namespace App\Http\Controllers;

use App\Services\RespaldoService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RespaldoController extends Controller
{
    public function __construct(private RespaldoService $respaldos) {}

    public function index()
    {
        return view('respaldos.index', [
            'respaldos' => $this->respaldos->listar(),
            'sqlite' => DB::connection()->getDriverName() === 'sqlite',
            'maximo' => RespaldoService::CONSERVAR,
        ]);
    }

    public function crear()
    {
        $nombre = $this->respaldos->crear('manual');

        return back()->with('ok', "Respaldo creado: $nombre");
    }

    public function descargar(string $nombre)
    {
        try {
            return response()->download($this->respaldos->ruta($nombre));
        } catch (RuntimeException $e) {
            abort(404, $e->getMessage());
        }
    }

    public function eliminar(string $nombre)
    {
        try {
            unlink($this->respaldos->ruta($nombre));
        } catch (RuntimeException $e) {
            abort(404, $e->getMessage());
        }

        return back()->with('ok', 'Respaldo eliminado.');
    }

    /** Restaura desde un respaldo guardado o desde un archivo .sqlite subido. */
    public function restaurar(Request $request)
    {
        $request->validate(['nombre' => 'nullable|string', 'archivo' => 'nullable|file|max:204800']);
        try {
            $ruta = $request->hasFile('archivo') ? $request->file('archivo')->getRealPath() : $this->respaldos->ruta((string) $request->nombre);
            $this->respaldos->restaurar($ruta);
        } catch (RuntimeException $e) {
            return back()->withErrors(['archivo' => $e->getMessage()]);
        }

        return back()->with('ok', 'Base de datos restaurada. Se guardó un respaldo del estado anterior.');
    }
}
