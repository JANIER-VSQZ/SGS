import { Link } from '@inertiajs/react';
import { ChevronRight, ClipboardList } from 'lucide-react';
import { PaginacionResultados } from '@/components/paginacion';
import { EstadoEjecucion } from '@/components/Solicitudes/EstadosTrabajo';
import { origenes } from '@/components/Solicitudes/opciones-trabajo';
import AlertaPlazo from '@/components/Solicitudes/Trabajos/AlertaPlazo';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import { show } from '@/routes/trabajos';
import type { TrabajosListadoProps } from '@/types/Solicitudes/trabajo';

const columnas = [
    'Trabajo',
    'Iniciativa',
    'Responsables',
    'Ejecución',
    'Prioridad operativa',
    'Fecha límite',
    'Acciones',
];

export default function TablaTrabajos({
    trabajos,
    titulo,
    misTrabajos,
    hayFiltros,
}: Pick<TrabajosListadoProps, 'trabajos' | 'misTrabajos'> & {
    titulo: string;
    hayFiltros: boolean;
}) {
    return (
        <>
            {trabajos.data.length === 0 ? (
                <div className="grid justify-items-center gap-2 px-4 py-12 text-center">
                    <ClipboardList
                        aria-hidden="true"
                        className="size-7 text-muted-foreground"
                    />
                    <p className="text-sm font-medium">
                        {hayFiltros
                            ? 'No hay trabajos que coincidan con los filtros.'
                            : misTrabajos
                              ? 'No tienes trabajos asignados.'
                              : 'No hay trabajos para mostrar.'}
                    </p>
                </div>
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full text-left text-sm">
                        <caption className="sr-only">{titulo}</caption>
                        <thead className="bg-muted/40 text-muted-foreground">
                            <tr>
                                {columnas.map((columna) => (
                                    <th
                                        key={columna}
                                        scope="col"
                                        className="px-4 py-3 font-medium"
                                    >
                                        {columna}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {trabajos.data.map((trabajo) => {
                                const detalle = show(trabajo.codigo, {
                                    query: misTrabajos ? { desde: 'mis' } : {},
                                });
                                return (
                                    <tr
                                        key={trabajo.id}
                                        className="align-top hover:bg-muted/25"
                                    >
                                        <th
                                            scope="row"
                                            className="min-w-48 px-4 py-3 text-left font-normal"
                                        >
                                            <Link
                                                href={detalle}
                                                className="font-medium wrap-anywhere hover:underline"
                                            >
                                                {trabajo.titulo}
                                            </Link>
                                            <p className="text-xs text-muted-foreground">
                                                {trabajo.servicio}
                                            </p>
                                        </th>
                                        <td className="min-w-44 px-4 py-3 wrap-anywhere">
                                            {trabajo.iniciativa.titulo}
                                            <p className="text-xs text-muted-foreground">
                                                {
                                                    origenes.find(
                                                        ({ id }) =>
                                                            id ===
                                                            trabajo.iniciativa
                                                                .origen,
                                                    )?.nombre
                                                }
                                            </p>
                                        </td>
                                        <td className="min-w-36 px-4 py-3">
                                            {trabajo.responsables.length ? (
                                                <ul className="grid gap-1">
                                                    {trabajo.responsables.map(
                                                        (responsable) => (
                                                            <li
                                                                key={
                                                                    responsable.usuario_id
                                                                }
                                                                className="wrap-anywhere"
                                                            >
                                                                {
                                                                    responsable.nombre
                                                                }
                                                                {responsable.principal && (
                                                                    <span className="block text-xs text-muted-foreground">
                                                                        Principal
                                                                    </span>
                                                                )}
                                                            </li>
                                                        ),
                                                    )}
                                                </ul>
                                            ) : (
                                                <Badge variant="secondary">
                                                    Sin asignar
                                                </Badge>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <EstadoEjecucion
                                                estado={
                                                    trabajo.estado_ejecucion
                                                }
                                            />
                                        </td>
                                        <td className="px-4 py-3">
                                            {trabajo.prioridad_operativa ?? '—'}
                                        </td>
                                        <td className="min-w-32 px-4 py-3">
                                            <div className="flex flex-col items-start gap-1">
                                                {fechaVisible(
                                                    trabajo.fecha_entrega_acordada,
                                                )}
                                                <AlertaPlazo {...trabajo} />
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={detalle}
                                                    aria-label={`Ver ${trabajo.titulo}`}
                                                >
                                                    Ver detalle{' '}
                                                    <ChevronRight aria-hidden="true" />
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}
            <PaginacionResultados
                {...trabajos}
                etiqueta="Paginación de trabajos"
            />
        </>
    );
}
