<?php

$permisosSoloComunicaciones = [
    'trabajos.asignar',
    'trabajos.reasignar',
    'trabajos.gestionar',
    'trabajos.ejecutar',
    'trabajos.cancelar',
    'entregables.crear',
    'entregables.editar',
    'entregables.eliminar',
    'entregables.registrar_impresion',
    'entregables.registrar_entrega',
    'entregables.gestionar_publicaciones',
];

$permisosLecturaEntregables = [
    'entregables.ver',
    'entregables.descargar',
];

$permisosAdministracionUsuarios = [
    'usuarios.ver',
    'usuarios.crear',
    'usuarios.asignar_roles',
    'usuarios.cambiar_estado',
    'usuarios.restablecer_contrasena',
];

$permisosCatalogos = [
    'tipos_cobertura.ver',
    'tipos_cobertura.crear',
    'tipos_cobertura.editar',
    'tipos_cobertura.cambiar_estado',
    'efemerides.ver',
    'efemerides.crear',
    'efemerides.editar',
    'efemerides.cambiar_estado',
    'plataformas.ver',
    'plataformas.crear',
    'plataformas.editar',
    'plataformas.cambiar_estado',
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

        ...$permisosCatalogos,

        // Solicitudes
        'iniciativas.ver',
        'iniciativas.ver_propias',
        'solicitudes.crear',
        'solicitudes.ver_propias',
        'solicitudes.ver_todas',
        'solicitudes.gestionar',
        'calendario.ver',
        'kanban.ver',
        'informes.ver',

        // Trabajos
        'trabajos.ver',
        'trabajos.ver_todos',
        ...$permisosSoloComunicaciones,
        ...$permisosLecturaEntregables,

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
    'permisos_catalogos' => $permisosCatalogos,
    'permisos_solo_comunicaciones' => $permisosSoloComunicaciones,
    'permisos_lectura_entregables' => $permisosLecturaEntregables,

];
