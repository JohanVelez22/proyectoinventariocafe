<?php

namespace App\Http\Controllers;

use App\Models\Foto;
use App\Models\OrdenServicio;
use App\Services\FotoService;
use App\Services\OrdenServicioService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FotoController extends Controller
{
    public function __construct(private FotoService $fotos) {}

    /** Sube una o varias fotos a un producto, máquina u orden. */
    public function store(Request $request, string $tipo, int $id)
    {
        abort_unless(isset(Foto::TIPOS[$tipo]), 404);
        abort_if($tipo === 'producto' && $request->user()->rol !== 'admin', 403, 'Solo el administrador cambia las fotos de los productos.');
        $request->validate([
            'fotos' => 'required|array|max:12',
            'fotos.*' => 'required|file|mimes:jpg,jpeg,png,webp|max:15360',
            'etapa' => ['nullable', Rule::in(array_keys(Foto::ETAPAS))],
            'descripcion' => 'nullable|string|max:255',
        ], ['fotos.*.max' => 'Cada foto puede pesar máximo 15 MB.', 'fotos.*.mimes' => 'Solo se aceptan fotos JPG, PNG o WebP.']);

        $modelo = Foto::TIPOS[$tipo]::findOrFail($id);
        ini_set('memory_limit', '512M'); // procesar fotos de 12+ megapíxeles
        foreach ($request->file('fotos') as $archivo) {
            $this->fotos->guardar($archivo, $modelo, $request->input('etapa', 'general'), $request->input('descripcion'));
        }
        if ($modelo instanceof OrdenServicio) {
            app(OrdenServicioService::class)->evento($modelo, 'nota',
                count($request->file('fotos')).' foto(s) agregada(s) · '.Foto::ETAPAS[$request->input('etapa', 'general')].($request->descripcion ? ': '.$request->descripcion : '.'));
        }

        return back()->with('ok', count($request->file('fotos')) === 1 ? 'Foto agregada.' : count($request->file('fotos')).' fotos agregadas.');
    }

    /** Sirve la imagen solo a usuarios con sesión (no quedan públicas en internet). */
    public function ver(Foto $foto, ?string $tamano = null)
    {
        $ruta = $this->fotos->rutaArchivo($foto, $tamano === 'min');
        abort_unless(is_file($ruta), 404);

        return response()->file($ruta, ['Cache-Control' => 'private, max-age=604800', 'Content-Type' => 'image/jpeg']);
    }

    public function destroy(Request $request, Foto $foto)
    {
        abort_if(in_array($foto->fotografiable_type, ['producto', 'usuario', 'tecnico'], true) && $request->user()->rol !== 'admin', 403);
        $this->fotos->eliminar($foto);

        return back()->with('ok', 'Foto eliminada.');
    }
}
