<?php

$permisosAdministracionUsuarios = [
    'usuarios.ver',
    'usuarios.crear',
    'usuarios.asignar_roles',
    'usuarios.cambiar_estado',
    'usuarios.restablecer_contrasena',
];

return [

    'permissions' => [

        // General
        'dashboard.ver',

        // Proyectos
        'proyectos.crear',
        'proyectos.ver',
        'proyectos.editar',
        'proyectos.cambiar_estado',

        // Patrocinadores
        'patrocinadores.ver',
        'patrocinadores.crear',
        'patrocinadores.editar',
        'patrocinadores.cambiar_estado',

        // Efemérides
        'efemerides.ver',
        'efemerides.crear',
        'efemerides.editar',
        'efemerides.cambiar_estado',

        // Solicitudes
        'solicitudes.crear',
        'solicitudes.ver_propias',
        'solicitudes.ver_todas',
        'solicitudes.gestionar',
        'calendario.ver',
        'kanban.ver',
        'informes.ver',

        // Organigrama
        'organigrama.ver',
        'empleados.gestionar',
        'puestos.gestionar',
        'departamentos.gestionar',
        'cargos.gestionar',
        'asignaciones.gestionar',
        'jerarquias.gestionar',

        // Administración
        'usuarios.gestionar',
        ...$permisosAdministracionUsuarios,
        'usuarios.vincular_empleado',
        'roles.gestionar',
        'permisos.gestionar',
        'modulos.gestionar',
        'bitacora.ver',

    ],

    'permisos_administracion_usuarios' => $permisosAdministracionUsuarios,

];
