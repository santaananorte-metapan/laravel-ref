<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PermisosSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Permisos base del sistema (guard admin)
        $permisos = [
            'ver.nacimientos'   => 'Ver partidas de nacimiento',
            'ver.matrimonios'   => 'Ver partidas de matrimonio',
            'ver.defunciones'   => 'Ver partidas de defunción',
            'ver.divorcios'     => 'Ver partidas de divorcio',
            'ver.otras'         => 'Ver otras partidas (juicio, reposición, etc.)',
            'gestionar.usuarios'=> 'Crear, editar y eliminar usuarios',
            'gestionar.roles'   => 'Administrar roles y permisos',
        ];

        foreach ($permisos as $name => $desc) {
            Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'admin'],
                ['description' => $desc]
            );
        }

        // admin: solo usuarios, roles y permisos. asistente: todo lo demás.
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'admin']);
        $admin->syncPermissions(['gestionar.usuarios', 'gestionar.roles']);

        $asistente = Role::firstOrCreate(['name' => 'asistente', 'guard_name' => 'admin']);
        $asistente->syncPermissions(array_filter(array_keys($permisos), fn ($p) => str_starts_with($p, 'ver.')));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
