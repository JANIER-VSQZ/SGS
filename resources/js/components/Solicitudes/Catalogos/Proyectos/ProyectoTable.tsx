import { Ellipsis } from 'lucide-react';
import { useRef } from 'react';
import EstadoActivo from '@/components/estado-activo';
import { PaginacionRango } from '@/components/paginacion';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type {
    Proyecto,
    ProyectosPaginados,
    PermisosProyecto,
} from '@/types/Solicitudes/Catalogos/proyecto';

interface Props {
    proyectos: ProyectosPaginados;
    permisos: PermisosProyecto;
    onAccion: (
        tipo: 'editar' | 'estado',
        proyecto: Proyecto,
        disparador: HTMLButtonElement | null,
    ) => void;
}

const formatoMes = new Intl.DateTimeFormat('es-HN', {
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});

export default function ProyectoTable({
    proyectos,
    permisos,
    onAccion,
}: Props) {
    const mostrarAcciones = permisos.editar || permisos.cambiarEstado;

    return (
        <>
            <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                    <caption className="sr-only">Proyectos registrados</caption>
                    <thead className="border-b bg-muted/50 text-muted-foreground">
                        <tr>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Nombre
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Patrocinador
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Finalización
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Estado
                            </th>
                            {mostrarAcciones && (
                                <th
                                    scope="col"
                                    className="w-px px-4 py-3 text-right font-medium"
                                >
                                    Acciones
                                </th>
                            )}
                        </tr>
                    </thead>

                    <tbody className="divide-y">
                        {proyectos.data.map((proyecto) => (
                            <tr key={proyecto.id}>
                                <th
                                    scope="row"
                                    className="px-4 py-3 font-medium wrap-anywhere"
                                >
                                    {proyecto.nombre}
                                    {proyecto.descripcion && (
                                        <p className="mt-1 font-normal whitespace-pre-line text-muted-foreground">
                                            {proyecto.descripcion}
                                        </p>
                                    )}
                                </th>

                                <td className="px-4 py-3 wrap-anywhere">
                                    {proyecto.patrocinador?.nombre ?? (
                                        <span className="text-muted-foreground">
                                            Sin patrocinador
                                        </span>
                                    )}
                                </td>
                                <td className="px-4 py-3">
                                    {proyecto.fecha_finalizacion ? (
                                        <time
                                            dateTime={
                                                proyecto.fecha_finalizacion
                                            }
                                        >
                                            {formatoMes.format(
                                                new Date(
                                                    `${proyecto.fecha_finalizacion}-01T00:00:00Z`,
                                                ),
                                            )}
                                        </time>
                                    ) : (
                                        <span className="text-muted-foreground">
                                            Sin fecha
                                        </span>
                                    )}
                                </td>
                                <td className="px-4 py-3">
                                    <EstadoActivo activo={proyecto.activo} />
                                </td>

                                {mostrarAcciones && (
                                    <td className="px-4 py-3 text-right">
                                        <AccionesProyecto
                                            proyecto={proyecto}
                                            permisos={permisos}
                                            onAccion={onAccion}
                                        />
                                    </td>
                                )}
                            </tr>
                        ))}

                        {proyectos.data.length === 0 && (
                            <tr>
                                <td
                                    colSpan={mostrarAcciones ? 5 : 4}
                                    className="px-4 py-12 text-center text-muted-foreground"
                                >
                                    No se encontraron proyectos.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            <PaginacionRango
                desde={proyectos.from ?? 0}
                hasta={proyectos.to ?? 0}
                total={proyectos.total}
                pagina={proyectos.current_page}
                ultima={proyectos.last_page}
                anterior={proyectos.prev_page_url}
                siguiente={proyectos.next_page_url}
            />
        </>
    );
}

function AccionesProyecto({
    proyecto,
    permisos,
    onAccion,
}: {
    proyecto: Proyecto;
    permisos: PermisosProyecto;
    onAccion: Props['onAccion'];
}) {
    const disparador = useRef<HTMLButtonElement>(null);
    const accionPendiente = useRef<'editar' | 'estado' | null>(null);

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    ref={disparador}
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={`Acciones de ${proyecto.nombre}`}
                >
                    <Ellipsis />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                onCloseAutoFocus={() => {
                    const accion = accionPendiente.current;
                    accionPendiente.current = null;

                    if (accion) onAccion(accion, proyecto, disparador.current);
                }}
            >
                {permisos.editar && (
                    <DropdownMenuItem
                        onSelect={() => {
                            accionPendiente.current = 'editar';
                        }}
                    >
                        Editar
                    </DropdownMenuItem>
                )}
                {permisos.cambiarEstado && (
                    <DropdownMenuItem
                        onSelect={() => {
                            accionPendiente.current = 'estado';
                        }}
                    >
                        {proyecto.activo ? 'Desactivar' : 'Activar'}
                    </DropdownMenuItem>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
