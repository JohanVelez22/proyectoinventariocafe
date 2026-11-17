<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UsuarioController extends Controller
{
    public function index()
    {
        return view('usuarios.index', ['usuarios' => User::orderByDesc('activo')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('usuarios.form', ['usuario' => new User(['rol' => 'vendedor', 'activo' => true])]);
    }

    public function store(Request $request)
    {
        User::create($this->validar($request));

        return redirect()->route('usuarios.index')->with('ok', 'Usuario creado.');
    }

    public function edit(User $usuario)
    {
        return view('usuarios.form', compact('usuario'));
    }

    public function update(Request $request, User $usuario)
    {
        $datos = $this->validar($request, $usuario);
        if ($usuario->is($request->user())) {
            // Nadie se quita a sí mismo el rol de administrador ni se desactiva.
            $datos['rol'] = $usuario->rol;
            $datos['activo'] = true;
        }
        $usuario->update($datos);

        return redirect()->route('usuarios.index')->with('ok', 'Usuario actualizado.');
    }

    private function validar(Request $request, ?User $usuario = null): array
    {
        $datos = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($usuario)],
            'rol' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$usuario ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        $datos['activo'] = $request->boolean('activo', true);

        return $datos;
    }
}
