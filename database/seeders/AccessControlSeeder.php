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

            Role::ADMINISTRADOR => $permissions,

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

                'proyectos.ver',
                'proyectos.crear',
                'proyectos.editar',
                'proyectos.cambiar_estado',

                'patrocinadores.ver',
                'patrocinadores.crear',
                'patrocinadores.editar',
                'patrocinadores.cambiar_estado',

                'efemerides.ver',
                'efemerides.crear',
                'efemerides.editar',
                'efemerides.cambiar_estado',
            ],

            Role::SOLICITANTE => [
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
                'proyectos.ver',
                'patrocinadores.ver',
                'efemerides.ver',
            ],
        ];

        foreach ($roles as $name => $permissions) {

            $role = Role::firstOrCreate([
                'nombre' => $name,
            ]);

            $ids = Permission::whereIn('nombre', $permissions)
                ->pluck('id')
                ->all();

            $role->permissions()->syncWithoutDetaching($ids);
        }

        $permisosAdministrativos = Permission::query()
            ->whereIn('nombre', config('access.permisos_administracion_usuarios'))
            ->pluck('id')->all();

        Role::query()->where('nombre', '!=', Role::ADMINISTRADOR)
            ->eachById(fn (Role $role) => $role->permissions()->detach($permisosAdministrativos));
    }
}
