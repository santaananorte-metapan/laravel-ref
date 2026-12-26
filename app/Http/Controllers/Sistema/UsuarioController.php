<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Administrador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class UsuarioController extends Controller
{
    public function index()
    {
        $roles = Role::where('guard_name', 'admin')->orderBy('name')->get();
        return view('admin.usuarios.index', compact('roles'));
    }

    public function tabla()
    {
        $usuarios = Administrador::with('roles')->orderBy('id')->get()->each(function ($u) {
            $u->esActual = $u->id === Auth::id();
        });

        return view('admin.usuarios.tabla', compact('usuarios'));
    }

    public function store(Request $request)
    {
        $regla = [
            'nombre'   => 'required|string|max:100',
            'usuario'  => 'required|string|max:100',
            'password' => 'required|string|min:5',
            'rol'      => 'required',
            'activo'   => 'nullable|boolean',
        ];
        if (Validator::make($request->all(), $regla)->fails()) {
            return ['success' => 0];
        }

        if (Administrador::where('usuario', $request->usuario)->exists()) {
            return ['success' => 1]; // usuario duplicado
        }

        $email = $this->correo($request);
        if ($email === false) return ['success' => 6];
        if ($email !== null && Administrador::where('email', $email)->exists()) {
            return ['success' => 5]; // email duplicado
        }

        $role = Role::where('id', $request->rol)->where('guard_name', 'admin')->first();
        if (!$role) return ['success' => 4];
        if (!$this->puedeAsignar($role)) return ['success' => 7];

        $u = new Administrador();
        $u->nombre   = $request->nombre;
        $u->usuario  = $request->usuario;
        $u->email    = $email;
        $u->password = $request->password; // cast 'hashed' lo cifra
        $u->activo   = $request->filled('activo') ? (int) $request->activo : 1;

        if ($u->save()) {
            $u->assignRole($role->name);
            return ['success' => 2];
        }

        return ['success' => 3];
    }

    public function info(Request $request)
    {
        $info = Administrador::find($request->id);
        if (!$info) return ['success' => 2];

        return [
            'success' => 1,
            'info'    => $info,
            'idrol'   => $info->roles->pluck('id'),
        ];
    }

    public function update(Request $request)
    {
        $usuario = Administrador::find($request->id);
        if (!$usuario) return ['success' => 3];
        if (!$this->puedeGestionar($usuario)) return ['success' => 7];

        $regla = [
            'nombre'   => 'required|string|max:100',
            'usuario'  => 'required|string|max:100',
            'password' => 'nullable|string|min:5',
            'rol'      => 'required',
            'activo'   => 'nullable|boolean',
        ];
        if (Validator::make($request->all(), $regla)->fails()) {
            return ['success' => 0];
        }

        if (Administrador::where('usuario', $request->usuario)->where('id', '!=', $request->id)->exists()) {
            return ['success' => 1]; // usuario duplicado
        }

        $email = $this->correo($request);
        if ($email === false) return ['success' => 6];
        if ($email !== null && Administrador::where('email', $email)->where('id', '!=', $request->id)->exists()) {
            return ['success' => 5];
        }

        $role = Role::where('id', $request->rol)->where('guard_name', 'admin')->first();
        if (!$role) return ['success' => 4];
        if (!$this->puedeAsignar($role)) return ['success' => 7];

        // Nadie puede desactivarse ni cambiarse el rol a sí mismo (evita quedarse sin administrador).
        if ($usuario->id === Auth::id()
            && (!$usuario->hasRole($role) || ($request->filled('activo') && !$request->boolean('activo')))) {
            return ['success' => 8];
        }

        $usuario->nombre  = $request->nombre;
        $usuario->usuario = $request->usuario;
        $usuario->email   = $email;
        if ($request->filled('password')) {
            $usuario->password = $request->password;
        }
        if ($request->filled('activo')) {
            $usuario->activo = (int) $request->activo;
        }
        $usuario->save();
        $usuario->syncRoles([$role]);

        return ['success' => 2];
    }

    public function destroy(Request $request)
    {
        $usuario = Administrador::find($request->id);
        if (!$usuario) return ['success' => 0];
        if ($usuario->id === Auth::id()) return ['success' => 3]; // no borrarse a sí mismo
        if (!$this->puedeGestionar($usuario)) return ['success' => 7];

        $usuario->syncRoles([]);
        $usuario->syncPermissions([]);
        $usuario->delete();

        return ['success' => 1];
    }

    /** Solo se puede asignar un rol cuyos permisos ya tenga quien lo asigna. */
    private function puedeAsignar(Role $role): bool
    {
        $yo = Auth::user();
        if ($yo->hasRole('admin')) return true;
        if ($role->name === 'admin') return false;

        return $role->permissions->pluck('name')->diff($yo->getAllPermissions()->pluck('name'))->isEmpty();
    }

    /** Solo se puede editar o borrar a quien no tenga más permisos que uno mismo. */
    private function puedeGestionar(Administrador $usuario): bool
    {
        $yo = Auth::user();
        if ($yo->hasRole('admin')) return true;
        if ($usuario->hasRole('admin')) return false;

        return $usuario->getAllPermissions()->pluck('name')->diff($yo->getAllPermissions()->pluck('name'))->isEmpty();
    }

    /** Correo normalizado: null si vacío, false si inválido. */
    private function correo(Request $request): string|null|false
    {
        $email = mb_strtolower(trim((string) $request->input('email')));
        if ($email === '') return null;
        return filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 150 ? $email : false;
    }
}
