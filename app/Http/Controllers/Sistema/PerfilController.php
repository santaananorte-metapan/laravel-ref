<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PerfilController extends Controller
{
    /** Muestra el formulario de perfil del usuario conectado. */
    public function edit()
    {
        $usuario = Auth::user();
        return view('admin.perfil.edit', compact('usuario'));
    }

    /** Actualiza nombre, usuario y (opcionalmente) la contraseña del propio usuario. */
    public function update(Request $request)
    {
        $usuario = Auth::user();

        $request->validate([
            'nombre'   => ['required', 'string', 'max:100'],
            'usuario'  => ['required', 'string', 'max:100', Rule::unique('administrador', 'usuario')->ignore($usuario->id)],
            'password' => ['nullable', 'string', 'min:5', 'confirmed'],
        ], [], [
            'nombre'   => 'nombre',
            'usuario'  => 'usuario',
            'password' => 'contraseña',
        ]);

        // Para cambiar la contraseña hay que confirmar la actual.
        if ($request->filled('password')) {
            if (!$request->filled('password_actual') || !Hash::check($request->password_actual, $usuario->password)) {
                return back()
                    ->withErrors(['password_actual' => 'La contraseña actual no es correcta.'])
                    ->withInput();
            }
            $usuario->password = $request->password; // el cast 'hashed' la cifra
        }

        $usuario->nombre  = $request->nombre;
        $usuario->usuario = $request->usuario;
        $usuario->save();

        return back()->with('status', 'Perfil actualizado correctamente.');
    }
}
