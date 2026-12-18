import { Link } from '@inertiajs/react';
import {
    CalendarClock,
    ClipboardList,
    Eye,
    Flag,
    Folder,
    UsersRound,
} from 'lucide-react';
import { PaginacionResultados } from '@/components/paginacion';
import { EstadoEjecucion } from '@/components/Solicitudes/EstadosTrabajo';
import {
    ejecuciones,
    origenes,
} from '@/components/Solicitudes/opciones-trabajo';
import AlertaPlazo from '@/components/Solicitudes/Trabajos/AlertaPlazo';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { fechaVisible } from '@/lib/formato';
import { show } from '@/routes/trabajos';
import type {
    TrabajoFila,
    TrabajosListadoProps,
} from '@/types/Solicitudes/trabajo';

export default function TarjetasTrabajos({
    trabajos,
    misTrabajos,
    hayFiltros,
}: Pick<TrabajosListadoProps, 'trabajos' | 'misTrabajos'> & {
    hayFiltros: boolean;
}) {
    const trabajosPorEstado = new Map<string, TrabajoFila[]>();

    for (const trabajo of trabajos.data) {
        const estado = trabajo.estado_ejecucion;
        const trabajosDelEstado = trabajosPorEstado.get(estado) ?? [];
        trabajosDelEstado.push(trabajo);
        trabajosPorEstado.set(estado, trabajosDelEstado);
    }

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
                <div className="@container grid gap-6 bg-muted/20 p-4 sm:p-5">
                    {Array.from(
                        trabajosPorEstado,
                        ([estado, trabajosDelEstado]) => {
                            const idTitulo = `trabajos-estado-${estado}`;
                            const nombre = ejecuciones.find(
                                ({ id }) => id === estado,
                            )?.nombre;

                            return (
                                <section
                                    key={estado}
                                    className="grid min-w-0 gap-4"
                                    aria-labelledby={idTitulo}
                                >
                                    <h2
                                        id={idTitulo}
                                        className="border-b pb-2 text-lg font-semibold"
                                    >
                                        {nombre ?? 'Sin estado'}
                                    </h2>
                                    <TrabajosPorActividad
                                        estado={estado}
                                        trabajos={trabajosDelEstado}
                                        misTrabajos={misTrabajos}
                                    />
                                </section>
                            );
                        },
                    )}
                </div>
            )}
            <PaginacionResultados
                {...trabajos}
                etiqueta="Paginación de trabajos"
            />
        </>
    );
}

function TrabajosPorActividad({
    estado,
    trabajos,
    misTrabajos,
}: {
    estado: string;
    trabajos: TrabajoFila[];
    misTrabajos: boolean;
}) {
    const trabajosPorActividad = new Map<
        string,
        { actividad: TrabajoFila['iniciativa']; trabajos: TrabajoFila[] }
    >();

    for (const trabajo of trabajos) {
        const actividad = trabajo.iniciativa;
        const grupo = trabajosPorActividad.get(actividad.codigo);

        if (grupo) {
            grupo.trabajos.push(trabajo);
        } else {
            trabajosPorActividad.set(actividad.codigo, {
                actividad,
                trabajos: [trabajo],
            });
        }
    }

    return Array.from(
        trabajosPorActividad.values(),
        ({ actividad, trabajos: trabajosActividad }) => {
            const idTitulo = `actividad-${estado}-${actividad.codigo}`;
            const origen = origenes.find(({ id }) => id === actividad.origen);

            return (
                <section
                    key={actividad.codigo}
                    className="grid min-w-0 gap-3"
                    aria-labelledby={idTitulo}
                >
                    <div className="flex flex-wrap items-center gap-2">
                        <h3
                            id={idTitulo}
                            className="flex min-w-0 items-start gap-2 text-base font-semibold"
                        >
                            <Folder
                                aria-hidden="true"
                                className="mt-1 size-4 shrink-0 text-muted-foreground"
                            />
                            <span className="wrap-anywhere">
                                {actividad.titulo}
                            </span>
                        </h3>
                        {origen && (
                            <Badge variant="outline">{origen.nombre}</Badge>
                        )}
                    </div>
                    <ul className="grid grid-cols-1 gap-3 md:@xl:grid-cols-2 md:@3xl:grid-cols-3">
                        {trabajosActividad.map((trabajo) => (
                            <li key={trabajo.id} className="min-w-0">
                                <TarjetaTrabajo
                                    trabajo={trabajo}
                                    misTrabajos={misTrabajos}
                                />
                            </li>
                        ))}
                    </ul>
                </section>
            );
        },
    );
}

function TarjetaTrabajo({
    trabajo,
    misTrabajos,
}: {
    trabajo: TrabajoFila;
    misTrabajos: boolean;
}) {
    const detalle = show(trabajo.codigo, {
        query: misTrabajos ? { desde: 'mis' } : {},
    });

    return (
        <Card className="relative h-full gap-0 py-0 transition-colors hover:border-primary/40">
            <div className="flex-1 p-4">
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <div className="min-w-0">
                        <h4 className="leading-snug font-semibold wrap-anywhere">
                            <Link
                                href={detalle}
                                className="after:absolute after:inset-0 after:rounded-xl hover:underline focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-ring"
                            >
                                {trabajo.titulo}
                            </Link>
                        </h4>
                        <p className="text-sm wrap-anywhere text-muted-foreground">
                            {trabajo.servicio}
                        </p>
                    </div>
                    <EstadoEjecucion estado={trabajo.estado_ejecucion} />
                </div>
                <dl className="mt-3 grid gap-2 text-sm text-muted-foreground">
                    <div>
                        <dt className="sr-only">Responsables</dt>
                        <dd className="flex items-start gap-2 wrap-anywhere">
                            <UsersRound
                                aria-hidden="true"
                                className="mt-0.5 size-4 shrink-0"
                            />
                            {trabajo.responsables.length > 0 ? (
                                <ul className="grid min-w-0 gap-1">
                                    {trabajo.responsables.map((responsable) => (
                                        <li key={responsable.usuario_id}>
                                            {responsable.nombre}
                                            {responsable.principal && (
                                                <span className="text-xs">
                                                    {' '}
                                                    (principal)
                                                </span>
                                            )}
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <Badge variant="secondary">Sin asignar</Badge>
                            )}
                        </dd>
                    </div>
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <dt className="flex items-center gap-2">
                            <Flag
                                aria-hidden="true"
                                className="size-4 shrink-0"
                            />
                            Prioridad operativa
                        </dt>
                        <dd className="font-medium wrap-anywhere text-foreground">
                            {trabajo.prioridad_operativa ?? '—'}
                        </dd>
                    </div>
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <dt className="flex items-center gap-2">
                            <CalendarClock
                                aria-hidden="true"
                                className="size-4 shrink-0"
                            />
                            Fecha límite
                        </dt>
                        <dd className="flex flex-wrap items-center gap-2">
                            <span className="font-medium text-foreground">
                                {fechaVisible(trabajo.fecha_entrega_acordada)}
                            </span>
                            <AlertaPlazo {...trabajo} />
                        </dd>
                    </div>
                </dl>
            </div>
            <div className="flex flex-wrap gap-1 border-t px-3 py-2">
                <Button
                    asChild
                    variant="ghost"
                    size="sm"
                    className="relative z-10"
                >
                    <Link
                        href={detalle}
                        aria-label={`Ver detalle de ${trabajo.titulo}`}
                    >
                        <Eye aria-hidden="true" /> Ver detalle
                    </Link>
                </Button>
            </div>
        </Card>
    );
}
