<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use Illuminate\Http\Request;

class ServicioController extends Controller
{
    public function index()
    {
        return view('servicios.index', ['servicios' => Servicio::orderByDesc('activo')->orderBy('nombre')->get()]);
    }

    public function create()
    {
        return view('servicios.form', ['servicio' => new Servicio]);
    }

    public function store(Request $request)
    {
        Servicio::create($this->validar($request));

        return redirect()->route('servicios.index')->with('ok', 'Servicio creado.');
    }

    public function edit(Servicio $servicio)
    {
        return view('servicios.form', compact('servicio'));
    }

    public function update(Request $request, Servicio $servicio)
    {
        $servicio->update($this->validar($request));

        return redirect()->route('servicios.index')->with('ok', 'Servicio actualizado.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => 'required|string|max:120',
            'descripcion' => 'nullable|string|max:1000',
            'tarifa' => 'required|numeric|min:0',
            'dias_proximo_mantenimiento' => 'nullable|integer|min:1|max:1095',
        ]) + ['activo' => $request->boolean('activo', true)];
    }
}
