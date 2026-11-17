<?php

namespace App\Http\Controllers;

use App\Services\RespaldoService;
use App\Support\Auditoria;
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
        Auditoria::registrar('respaldo', 'respaldo', 'Creó un respaldo manual', despues: ['archivo' => basename($nombre)], referencia: basename($nombre));

        return back()->with('ok', "Respaldo creado: $nombre");
    }

    public function descargar(string $nombre)
    {
        try {
            $ruta = $this->respaldos->ruta($nombre);
            Auditoria::registrar('respaldo', 'respaldo', 'Descargó un respaldo', despues: ['archivo' => $nombre], referencia: $nombre);

            return response()->download($ruta);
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

        Auditoria::registrar('eliminado', 'respaldo', 'Eliminó un respaldo', antes: ['archivo' => $nombre], referencia: $nombre);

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

        // Se registra en la base ya restaurada, para que quede constancia de quién la restauró y cuándo
        Auditoria::registrar('restaurado', 'respaldo', 'Restauró la base de datos desde un respaldo',
            despues: ['archivo' => $archivo = $request->hasFile('archivo') ? $request->file('archivo')->getClientOriginalName() : (string) $request->nombre],
            referencia: $archivo, usuario: $request->user());

        return back()->with('ok', 'Base de datos restaurada. Se guardó un respaldo del estado anterior.');
    }
}
