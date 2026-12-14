import { Link } from '@inertiajs/react';
import {
    CalendarClock,
    Eye,
    Folder,
    Pencil,
    UserRound,
    XCircle,
} from 'lucide-react';
import { PaginacionResultados } from '@/components/paginacion';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { fechaVisible } from '@/lib/formato';
import { cn } from '@/lib/utils';
import { edit, show } from '@/routes/iniciativas';
import { show as mostrarAprobacion } from '@/routes/solicitudes/aprobaciones';
import type { PaginaConEnlaces } from '@/types/paginacion';
import type {
    Encabezado,
    SolicitudListado,
} from '@/types/Solicitudes/iniciativa';

const grupos = [
    {
        id: 'pendientes_revision',
        titulo: 'Pendientes de revisión',
        acento: 'bg-amber-500',
    },
    {
        id: 'esperando_correcciones',
        titulo: 'Esperando correcciones',
        acento: 'bg-sky-500',
    },
    {
        id: 'resueltas',
        titulo: 'Aprobaciones y rechazos',
        acento: 'bg-indigo-500',
    },
    { id: 'otras', titulo: 'Otras solicitudes', acento: 'bg-muted-foreground' },
] as const;

export default function TarjetasSolicitudes({
    solicitudes,
    filtrado,
    onCancelar,
}: {
    solicitudes: PaginaConEnlaces<SolicitudListado>;
    filtrado: boolean;
    onCancelar: (solicitud: Encabezado) => void;
}) {
    if (solicitudes.total === 0) {
        return (
            <p className="px-4 py-10 text-center text-sm text-muted-foreground">
                {filtrado
                    ? 'No hay solicitudes que coincidan con los filtros.'
                    : 'Aún no hay solicitudes registradas.'}
            </p>
        );
    }

    return (
        <>
            <div className="@container grid gap-6 bg-muted/20 p-4 sm:p-5">
                {grupos.map(({ id, titulo, acento }) => {
                    const tarjetas = solicitudes.data.filter(
                        (solicitud) => solicitud.grupo_aprobacion === id,
                    );
                    if (tarjetas.length === 0) return null;

                    return (
                        <section
                            key={id}
                            className="grid gap-3"
                            aria-labelledby={`grupo-${id}`}
                        >
                            <h2
                                id={`grupo-${id}`}
                                className="flex items-center gap-2 text-base font-semibold"
                            >
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'size-2 shrink-0 rounded-full',
                                        acento,
                                    )}
                                />
                                {titulo}
                            </h2>
                            <ul className="grid grid-cols-1 gap-3 md:@xl:grid-cols-2 md:@3xl:grid-cols-3">
                                {tarjetas.map((solicitud) => (
                                    <li
                                        key={solicitud.codigo}
                                        className="min-w-0"
                                    >
                                        <TarjetaSolicitud
                                            solicitud={solicitud}
                                            onCancelar={onCancelar}
                                        />
                                    </li>
                                ))}
                            </ul>
                        </section>
                    );
                })}
            </div>
            <PaginacionResultados
                {...solicitudes}
                etiqueta="Paginación de solicitudes"
            />
        </>
    );
}

function TarjetaSolicitud({
    solicitud,
    onCancelar,
}: {
    solicitud: SolicitudListado;
    onCancelar: (solicitud: Encabezado) => void;
}) {
    const detalle = show({ codigo: solicitud.codigo });
    const destino = solicitud.puede_revisar
        ? mostrarAprobacion({ iniciativa: solicitud.codigo })
        : detalle;

    return (
        <Card className="relative h-full gap-0 py-0 transition-colors hover:border-primary/40">
            <div className="flex-1 p-4">
                <h3 className="leading-snug font-semibold wrap-anywhere">
                    <Link
                        href={destino}
                        aria-label={
                            solicitud.puede_revisar
                                ? `Revisar ${solicitud.nombre_actividad}`
                                : undefined
                        }
                        className="after:absolute after:inset-0 after:rounded-xl hover:underline focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-ring"
                    >
                        {solicitud.nombre_actividad}
                    </Link>
                </h3>
                <dl className="mt-3 grid gap-2 text-sm text-muted-foreground">
                    {solicitud.proyecto && (
                        <div>
                            <dt className="sr-only">Proyecto</dt>
                            <dd className="flex items-start gap-2 wrap-anywhere">
                                <Folder
                                    aria-hidden="true"
                                    className="mt-0.5 size-4 shrink-0"
                                />
                                <span>{solicitud.proyecto}</span>
                            </dd>
                        </div>
                    )}
                    <div>
                        <dt className="sr-only">Solicitante</dt>
                        <dd className="flex items-start gap-2 wrap-anywhere">
                            <UserRound
                                aria-hidden="true"
                                className="mt-0.5 size-4 shrink-0"
                            />
                            <span>{solicitud.persona ?? '—'}</span>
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
                        <dd className="font-medium text-foreground">
                            {fechaVisible(solicitud.fecha_limite)}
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
                        aria-label={`Ver ${solicitud.nombre_actividad}`}
                    >
                        <Eye aria-hidden="true" /> Ver
                    </Link>
                </Button>
                {solicitud.puede_editar && (
                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="relative z-10"
                    >
                        <Link
                            href={edit(solicitud.id)}
                            aria-label={`Editar ${solicitud.nombre_actividad}`}
                        >
                            <Pencil aria-hidden="true" /> Editar
                        </Link>
                    </Button>
                )}
                {solicitud.puede_cancelar && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="relative z-10 text-destructive hover:text-destructive"
                        aria-label={`Cancelar ${solicitud.nombre_actividad}`}
                        onClick={() => onCancelar(solicitud)}
                    >
                        <XCircle aria-hidden="true" /> Cancelar
                    </Button>
                )}
            </div>
        </Card>
    );
}
