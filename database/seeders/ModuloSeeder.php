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
        if (Modulo::query()->where('ruta', 'catalogos.proyectos.index')->doesntExist()) {
            Modulo::query()->where('ruta', 'Catalogos.Proyectos.index')
                ->update(['ruta' => 'catalogos.proyectos.index']);
        }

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
                'nombre' => 'Iniciativas comunicacionales',
                'ruta' => 'iniciativas.index',
                'grupo' => 'General',
                'icono' => 'ScrollText',
                'permiso' => 'iniciativas.ver',
                'orden' => 2,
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
                'permiso' => 'usuarios.ver',
                'orden' => 20,
            ],
            [
                'nombre' => 'Proyectos',
                'ruta' => 'catalogos.proyectos.index',
                'grupo' => 'Catálogos',
                'icono' => 'ScrollText',
                'permiso' => 'proyectos.ver',
                'orden' => 30,
            ],
            [
                'nombre' => 'Efemérides',
                'ruta' => 'catalogos.efemerides.index',
                'grupo' => 'Catálogos',
                'icono' => 'CalendarDays',
                'permiso' => 'efemerides.ver',
                'orden' => 31,
            ],
            [
                'nombre' => 'Servicios de cobertura',
                'ruta' => 'catalogos.tipos-cobertura.index',
                'grupo' => 'Catálogos',
                'icono' => 'Camera',
                'permiso' => 'tipos_cobertura.ver',
                'orden' => 32,
            ],
            [
                'nombre' => 'Mis solicitudes',
                'ruta' => 'solicitudes.index',
                'grupo' => 'Solicitudes',
                'icono' => 'ScrollText',
                'permiso' => 'solicitudes.ver_propias',
                'orden' => 3,
            ],
            [
                'nombre' => 'Todas las solicitudes',
                'ruta' => 'solicitudes.todas',
                'grupo' => 'Solicitudes',
                'icono' => 'ScrollText',
                'permiso' => 'solicitudes.ver_todas',
                'orden' => 4,
            ],
            [
                'nombre' => 'Planificaciones',
                'ruta' => 'planificaciones.index',
                'grupo' => 'Planificaciones',
                'icono' => 'CalendarDays',
                'permiso' => 'solicitudes.ver_todas',
                'orden' => 5,
            ],
            [
                'nombre' => 'Aprobación de solicitudes',
                'ruta' => 'solicitudes.aprobaciones.index',
                'grupo' => 'Solicitudes',
                'icono' => 'ScrollText',
                'permiso' => 'solicitudes.ver_todas',
                'orden' => 6,
            ],
            [
                'nombre' => 'Calendario de actividades',
                'ruta' => 'calendario.index',
                'grupo' => 'Solicitudes',
                'icono' => 'CalendarDays',
                'permiso' => 'calendario.ver',
                'orden' => 7,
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
