<?php

namespace Database\Seeders;

use App\Models\Modulo;
use App\Models\Permission;
use Illuminate\Database\Seeder;

class ModuloSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modulos = [

            [
                'nombre' => 'Inicio',
                'ruta' => 'dashboard',
                'grupo' => 'General',
                'icono' => 'LayoutDashboard',
                'permiso' => 'dashboard.ver',
                'orden' => 1,
            ],

            [
                'nombre' => 'Administración de organigrama',
                'ruta' => 'organigrama.dashboard',
                'grupo' => 'Organigrama',
                'icono' => 'LayoutDashboard',
                'permiso' => 'empleados.gestionar',
                'orden' => 9,
            ],

            [
                'nombre' => 'Organigrama',
                'ruta' => 'organigrama.index',
                'grupo' => 'Organigrama',
                'icono' => 'Network',
                'permiso' => 'organigrama.ver',
                'orden' => 10,
            ],

            [
                'nombre' => 'Empleados',
                'ruta' => 'organigrama.empleados.index',
                'grupo' => 'Organigrama',
                'icono' => 'Users',
                'permiso' => 'empleados.gestionar',
                'orden' => 11,
            ],

            [
                'nombre' => 'Usuarios',
                'ruta' => 'admin.usuarios.index',
                'grupo' => 'Administración',
                'icono' => 'UserCog',
                'permiso' => 'usuarios.gestionar',
                'orden' => 20,
            ],

        ];

        foreach ($modulos as $modulo) {

            $permission = Permission::where(
                'nombre',
                $modulo['permiso']
            )->firstOrFail();

            unset($modulo['permiso']);

            Modulo::updateOrCreate(
                ['ruta' => $modulo['ruta']],
                [
                    ...$modulo,
                    'permission_id' => $permission->id,
                ]
            );
        }
    }
}
