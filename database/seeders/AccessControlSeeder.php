<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class AccessControlSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = config('access.permissions');

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'nombre' => $permission,
            ]);
        }

        $roles = [

            'administrador' => $permissions,

            'comunicaciones' => [
                'dashboard.ver',
                'solicitudes.crear',
                'solicitudes.ver_propias',
                'solicitudes.ver_todas',
                'solicitudes.gestionar',
                'calendario.ver',
                'kanban.ver',
                'informes.ver',

                'organigrama.ver',
                'empleados.gestionar',
                'puestos.gestionar',
                'departamentos.gestionar',
                'cargos.gestionar',
                'asignaciones.gestionar',
                'jerarquias.gestionar',
            ],

            'solicitante' => [
                'dashboard.ver',
                'solicitudes.crear',
                'solicitudes.ver_propias',
            ],

            'solo_lectura' => [
                'dashboard.ver',
                'solicitudes.ver_todas',
                'calendario.ver',
                'kanban.ver',
                'informes.ver',
            ],
        ];

        foreach ($roles as $name => $permissions) {

            $role = Role::firstOrCreate([
                'nombre' => $name,
            ]);

            $ids = Permission::whereIn('nombre', $permissions)
                ->pluck('id')
                ->all();

            $role->permissions()->sync($ids);
        }
    }
}
