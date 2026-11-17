<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Mi perfil: cada usuario (cualquier rol) cambia su nombre, su foto y su contraseña. */
class PerfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('perfil', ['usuario' => $request->user()]);
    }

    public function update(Request $request)
    {
        $usuario = $request->user();
        $datos = $request->validate([
            'name' => 'required|string|max:120',
            'foto' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:15360',
            'clave_actual' => 'nullable|required_with:password|string',
            'password' => ['nullable', 'confirmed', Password::min(8)->mixedCase()->numbers()],
        ], [
            'foto.mimes' => 'La foto debe ser JPG, PNG o WebP.',
            'foto.max' => 'La foto puede pesar máximo 15 MB.',
            'clave_actual.required_with' => 'Escriba su contraseña actual para cambiarla.',
        ]);

        if (filled($datos['password'] ?? null)) {
            if (! Hash::check($datos['clave_actual'], $usuario->password)) {
                return back()->withErrors(['clave_actual' => 'La contraseña actual no es correcta.'])->withInput();
            }
            if (config('ricambio.demo') && in_array($usuario->email, array_column(config('ricambio.demo_cuentas'), 1), true)) {
                return back()->withErrors(['demo' => 'En la demostración no se cambia la contraseña de las cuentas de prueba.']);
            }
            $usuario->password = $datos['password'];
        }

        $usuario->name = $datos['name'];
        $usuario->save();
        $usuario->cambiarFotoPerfil($request->file('foto'), $request->boolean('quitar_foto'));

        return redirect()->route('perfil')->with('ok', 'Perfil actualizado.');
    }
}
