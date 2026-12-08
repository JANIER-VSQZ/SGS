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
        $permisosCatalogos = config('access.permisos_catalogos');
        $permisosSoloComunicaciones = config('access.permisos_solo_comunicaciones');
        $permisosLecturaEntregables = config('access.permisos_lectura_entregables');

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'nombre' => $permission,
            ]);
        }

        $roles = [

            Role::ADMINISTRADOR => array_values(array_diff($permissions, $permisosSoloComunicaciones)),

            'comunicaciones' => [
                'dashboard.ver',
                'iniciativas.ver',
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

                ...$permisosCatalogos,

                'trabajos.ver',
                'trabajos.ver_todos',
                ...$permisosSoloComunicaciones,
                ...$permisosLecturaEntregables,
            ],

            Role::SOLICITANTE => [
                'dashboard.ver',
                'iniciativas.ver_propias',
                'solicitudes.crear',
                'solicitudes.ver_propias',
                ...$permisosLecturaEntregables,
            ],

            'solo_lectura' => [
                'dashboard.ver',
                'iniciativas.ver',
                'solicitudes.ver_todas',
                'calendario.ver',
                'kanban.ver',
                'informes.ver',
                'proyectos.ver',
                'patrocinadores.ver',
                ...array_filter($permisosCatalogos, fn (string $permiso): bool => str_ends_with($permiso, '.ver')),
                'trabajos.ver',
                'trabajos.ver_todos',
                ...$permisosLecturaEntregables,
            ],
        ];

        foreach ($roles as $name => $permissions) {

            $role = Role::firstOrCreate([
                'nombre' => $name,
            ]);

            if ($name === Role::ADMINISTRADOR) {
                $role->permissions()->detach(
                    Permission::query()->whereIn('nombre', $permisosSoloComunicaciones)->pluck('id')->all(),
                );
            }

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
