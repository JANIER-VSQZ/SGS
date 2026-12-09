import { Ellipsis, UserPlus } from 'lucide-react';
import EstadoActivo from '@/components/estado-activo';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    etiquetaCorreo,
    etiquetaRol,
    impedimentos,
} from '@/lib/gestion-usuarios';
import type {
    GestionUsuariosProps,
    Operacion,
    Permisos,
    Persona,
    Usuario,
} from '@/types/gestion-usuarios';

const celda = 'px-4 py-3 align-middle';

const fechaHonduras = new Intl.DateTimeFormat('es-HN', {
    dateStyle: 'medium',
    timeZone: 'UTC',
});

function Identidad({ persona }: { persona: Persona }) {
    const iniciales = persona.nombre
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((palabra) => palabra.charAt(0).toLocaleUpperCase('es-HN'))
        .join('');

    return (
        <span className="flex items-center gap-3 font-medium">
            <Avatar className="shrink-0" aria-hidden="true">
                {persona.fotografia && (
                    <AvatarImage src={persona.fotografia} alt="" />
                )}
                <AvatarFallback>{iniciales}</AvatarFallback>
            </Avatar>
            {persona.nombre}
        </span>
    );
}

function AccionesUsuario({
    usuario,
    permisos,
    seleccionar,
}: {
    usuario: Usuario;
    permisos: Permisos;
    seleccionar: (operacion: Operacion) => void;
}) {
    const puedeCambiarRol = permisos.cambiar_rol && !usuario.es_propio;
    const puedeCambiarEstado =
        permisos.cambiar_estado &&
        !usuario.es_propio &&
        (usuario.activo || !usuario.empleado_inactivo);

    if (!puedeCambiarRol && !puedeCambiarEstado && !permisos.restablecer) {
        return <span className="text-muted-foreground">—</span>;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    aria-label={'Acciones de ' + usuario.nombre}
                >
                    <Ellipsis />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                {puedeCambiarRol && (
                    <DropdownMenuItem
                        onSelect={() => seleccionar({ tipo: 'rol', usuario })}
                    >
                        Cambiar rol
                    </DropdownMenuItem>
                )}
                {permisos.cambiar_estado && !usuario.es_propio && (
                    <DropdownMenuItem
                        disabled={!puedeCambiarEstado}
                        onSelect={() =>
                            seleccionar({ tipo: 'estado', usuario })
                        }
                    >
                        {usuario.activo ? 'Desactivar' : 'Activar'}
                        {!puedeCambiarEstado && ' (empleado inactivo)'}
                    </DropdownMenuItem>
                )}
                {permisos.restablecer && (
                    <DropdownMenuItem
                        onSelect={() =>
                            seleccionar({ tipo: 'restablecer', usuario })
                        }
                    >
                        Enviar enlace de contraseña
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

export default function GestionUsuariosTabla({
    usuarios,
    empleados,
    permisos,
    esUsuarios,
    seleccionar,
}: Pick<GestionUsuariosProps, 'usuarios' | 'empleados' | 'permisos'> & {
    esUsuarios: boolean;
    seleccionar: (operacion: Operacion) => void;
}) {
    const columnas = esUsuarios
        ? [
              'Nombre',
              'Correo electrónico',
              'Empleado vinculado',
              'Rol',
              'Estado',
              'Fecha de creación',
              'Acciones',
          ]
        : [
              'Empleado',
              'Correo seleccionado',
              'Tipo de correo',
              'Puesto',
              'Sede',
              'Estado',
              'Disponibilidad',
              'Acción',
          ];

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
                <caption className="sr-only">
                    {esUsuarios
                        ? 'Usuarios registrados'
                        : 'Empleados sin cuenta'}
                </caption>
                <thead className="border-b bg-muted/50 text-muted-foreground">
                    <tr>
                        {columnas.map((columna) => (
                            <th
                                scope="col"
                                className="px-4 py-3 font-medium whitespace-nowrap"
                                key={columna}
                            >
                                {columna}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {usuarios?.data.map((usuario) => (
                        <tr key={usuario.id}>
                            <th scope="row" className={celda}>
                                <Identidad persona={usuario} />
                            </th>
                            <td className={celda}>{usuario.correo}</td>
                            <td className={celda}>{usuario.empleado ?? '—'}</td>
                            <td className={celda}>
                                <div className="flex flex-wrap gap-1">
                                    {usuario.roles.length
                                        ? usuario.roles.map((asignado) => (
                                              <Badge
                                                  key={asignado.id}
                                                  variant="outline"
                                              >
                                                  {etiquetaRol(asignado.nombre)}
                                              </Badge>
                                          ))
                                        : 'Sin rol'}
                                </div>
                            </td>
                            <td className={celda}>
                                <EstadoActivo activo={usuario.activo} />
                            </td>
                            <td className={celda}>
                                {usuario.creado
                                    ? fechaHonduras.format(
                                          new Date(usuario.creado),
                                      )
                                    : '—'}
                            </td>
                            <td className={celda}>
                                <AccionesUsuario
                                    usuario={usuario}
                                    permisos={permisos}
                                    seleccionar={seleccionar}
                                />
                            </td>
                        </tr>
                    ))}
                    {empleados?.data.map((empleado) => (
                        <tr key={empleado.id}>
                            <th scope="row" className={celda}>
                                <Identidad persona={empleado} />
                            </th>
                            <td className={celda}>{empleado.correo ?? '—'}</td>
                            <td className={celda}>
                                {etiquetaCorreo(empleado)}
                            </td>
                            <td className={celda}>{empleado.puesto ?? '—'}</td>
                            <td className={celda}>{empleado.sede ?? '—'}</td>
                            <td className={celda}>
                                <EstadoActivo activo={empleado.activo} />
                            </td>
                            <td className={celda}>
                                <Badge
                                    variant="outline"
                                    className={
                                        empleado.motivo
                                            ? 'border-destructive/40 text-destructive dark:text-red-400'
                                            : ''
                                    }
                                >
                                    {empleado.motivo
                                        ? impedimentos[empleado.motivo]
                                        : 'Disponible'}
                                </Badge>
                            </td>
                            <td className={celda}>
                                {permisos.crear && (
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        disabled={empleado.motivo !== null}
                                        onClick={() =>
                                            seleccionar({
                                                tipo: 'crear',
                                                empleado,
                                            })
                                        }
                                        aria-label={
                                            'Crear cuenta para ' +
                                            empleado.nombre
                                        }
                                    >
                                        <UserPlus /> Crear cuenta
                                    </Button>
                                )}
                            </td>
                        </tr>
                    ))}
                    {!(usuarios ?? empleados)?.data.length && (
                        <tr>
                            <td
                                colSpan={columnas.length}
                                className="px-4 py-12 text-center text-muted-foreground"
                            >
                                {esUsuarios
                                    ? 'No se encontraron usuarios.'
                                    : 'No se encontraron empleados sin cuenta.'}
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
        </div>
    );
}
