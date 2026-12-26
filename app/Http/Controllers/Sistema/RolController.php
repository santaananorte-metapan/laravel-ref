<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolController extends Controller
{
    private function limpiarCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function index()
    {
        return view('admin.roles.index');
    }

    public function tabla()
    {
        $roles = Role::where('guard_name', 'admin')
            ->withCount(['permissions', 'users'])
            ->orderBy('id')
            ->get();

        return view('admin.roles.tabla', compact('roles'));
    }

    public function store(Request $request)
    {
        if (Validator::make($request->all(), ['nombre' => 'required|string|max:100'])->fails()) {
            return ['success' => 0];
        }
        $nombre = trim($request->nombre);
        if (Role::where('name', $nombre)->where('guard_name', 'admin')->exists()) {
            return ['success' => 1]; // ya existe
        }

        Role::create(['name' => $nombre, 'guard_name' => 'admin']);
        $this->limpiarCache();

        return ['success' => 2];
    }

    public function destroy(Request $request)
    {
        $role = Role::where('id', $request->id)->where('guard_name', 'admin')->first();
        if (!$role) return ['success' => 0];
        if (in_array($role->name, ['admin', 'asistente'], true)) return ['success' => 3]; // roles base del sistema
        if ($role->users()->count() > 0) return ['success' => 2]; // tiene usuarios asignados

        $role->delete();
        $this->limpiarCache();

        return ['success' => 1];
    }

    /** Permisos de un rol: lista todos marcando los asignados. */
    public function permisos($id)
    {
        $rol = Role::where('id', $id)->where('guard_name', 'admin')->firstOrFail();
        $permisos = Permission::where('guard_name', 'admin')->orderBy('name')->get();
        $asignados = $rol->permissions->pluck('id')->toArray();

        return view('admin.roles.permisos', compact('rol', 'permisos', 'asignados'));
    }

    /** Guarda (sincroniza) los permisos de un rol. */
    public function guardarPermisos(Request $request, $id)
    {
        $rol = Role::where('id', $id)->where('guard_name', 'admin')->first();
        if (!$rol) return ['success' => 0];

        // El rol admin es fijo: solo administra usuarios, roles y permisos.
        if ($rol->name === 'admin') {
            $rol->syncPermissions(['gestionar.usuarios', 'gestionar.roles']);
            $this->limpiarCache();
            return ['success' => 1];
        }

        $ids = array_filter((array) $request->input('permisos', []));
        $permisos = Permission::where('guard_name', 'admin')->whereIn('id', $ids)->get();
        $rol->syncPermissions($permisos);
        $this->limpiarCache();

        return ['success' => 1];
    }

    /** Crear un permiso nuevo. */
    public function crearPermiso(Request $request)
    {
        if (Validator::make($request->all(), ['nombre' => 'required|string|max:100'])->fails()) {
            return ['success' => 0];
        }
        $nombre = trim($request->nombre);
        if (Permission::where('name', $nombre)->where('guard_name', 'admin')->exists()) {
            return ['success' => 1];
        }

        Permission::create([
            'name'        => $nombre,
            'guard_name'  => 'admin',
            'description' => trim((string) $request->descripcion) ?: null,
        ]);
        $this->limpiarCache();

        return ['success' => 2];
    }

    /** Borrar un permiso global. */
    public function borrarPermiso(Request $request)
    {
        $permiso = Permission::where('id', $request->id)->where('guard_name', 'admin')->first();
        if (!$permiso) return ['success' => 0];

        $permiso->delete();
        $this->limpiarCache();

        return ['success' => 1];
    }
}
