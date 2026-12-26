<?php

namespace Database\Seeders;

use App\Models\Administrador;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $rol = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'admin']);

        $admin = Administrador::firstOrCreate(
            ['usuario' => 'admin'],
            [
                'nombre'   => 'Administrador',
                'email'    => 'admin@ref.local',
                'password' => Hash::make('admin123'),
                'activo'   => 1,
            ]
        );

        if (! $admin->hasRole('admin')) {
            $admin->assignRole($rol);
        }
    }
}
