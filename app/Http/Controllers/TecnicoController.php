<?php

namespace App\Http\Controllers;

use App\Models\Tecnico;
use App\Models\User;
use Illuminate\Http\Request;

class TecnicoController extends Controller
{
    public function index()
    {
        $tecnicos = Tecnico::with('user')->withCount(['ordenes as abiertas_count' => fn ($q) => $q->abiertas()])
            ->orderByDesc('activo')->orderBy('nombre')->get();

        return view('tecnicos.index', compact('tecnicos'));
    }

    public function create()
    {
        return view('tecnicos.form', ['tecnico' => new Tecnico(['comision_pct' => 0]), 'usuarios' => $this->usuarios()]);
    }

    public function store(Request $request)
    {
        Tecnico::create($this->validar($request));

        return redirect()->route('tecnicos.index')->with('ok', 'Técnico creado.');
    }

    public function edit(Tecnico $tecnico)
    {
        return view('tecnicos.form', ['tecnico' => $tecnico, 'usuarios' => $this->usuarios()]);
    }

    public function update(Request $request, Tecnico $tecnico)
    {
        $tecnico->update($this->validar($request));

        return redirect()->route('tecnicos.index')->with('ok', 'Técnico actualizado.');
    }

    private function usuarios()
    {
        return User::where('activo', true)->orderBy('name')->get();
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => 'required|string|max:120',
            'documento' => 'nullable|string|max:30',
            'telefono' => 'nullable|string|max:30',
            'especialidad' => 'nullable|string|max:120',
            'comision_pct' => 'required|numeric|min:0|max:100',
            'user_id' => 'nullable|exists:users,id',
        ]) + ['activo' => $request->boolean('activo', true)];
    }
}
