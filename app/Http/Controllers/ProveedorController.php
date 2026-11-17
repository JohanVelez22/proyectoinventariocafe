<?php

namespace App\Http\Controllers;

use App\Models\Proveedor;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    public function index(Request $request)
    {
        $proveedores = Proveedor::withCount(['productos', 'importaciones'])
            ->when($request->q, fn ($q, $t) => $q->where('nombre', 'like', "%$t%"))
            ->orderByDesc('activo')->orderBy('nombre')->paginate(25)->withQueryString();

        return view('proveedores.index', compact('proveedores'));
    }

    public function create()
    {
        return view('proveedores.form', ['proveedor' => new Proveedor(['tipo' => 'internacional', 'moneda' => 'EUR'])]);
    }

    public function store(Request $request)
    {
        Proveedor::create($this->validar($request));

        return redirect()->route('proveedores.index')->with('ok', 'Proveedor creado.');
    }

    public function edit(Proveedor $proveedor)
    {
        return view('proveedores.form', compact('proveedor'));
    }

    public function update(Request $request, Proveedor $proveedor)
    {
        $proveedor->update($this->validar($request));

        return redirect()->route('proveedores.index')->with('ok', 'Proveedor actualizado.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'tipo' => 'required|in:nacional,internacional',
            'documento' => 'nullable|string|max:40',
            'nombre' => 'required|string|max:150',
            'pais' => 'nullable|string|max:60',
            'ciudad' => 'nullable|string|max:80',
            'moneda' => 'required|in:EUR,USD,COP',
            'contacto' => 'nullable|string|max:100',
            'telefono' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:120',
            'sitio_web' => 'nullable|string|max:150',
            'notas' => 'nullable|string|max:2000',
        ]) + ['activo' => $request->boolean('activo', true)];
    }
}
