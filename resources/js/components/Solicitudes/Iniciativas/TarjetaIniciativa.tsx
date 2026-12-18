import { Link } from '@inertiajs/react';
import {
    CalendarClock,
    CalendarDays,
    Eye,
    Folder,
    Pencil,
    UserRound,
    XCircle,
} from 'lucide-react';
import { EstadosTrabajo } from '@/components/Solicitudes/EstadosTrabajo';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { fechaVisible } from '@/lib/formato';
import { edit, show } from '@/routes/iniciativas';
import { show as mostrarAprobacion } from '@/routes/solicitudes/aprobaciones';
import type {
    Encabezado,
    IniciativaFila,
    SolicitudListado,
} from '@/types/Solicitudes/iniciativa';
import AvanceEjecucion from './AvanceEjecucion';

export default function TarjetaIniciativa({
    solicitud,
    campana,
    onCancelar,
}: (
    | { solicitud: SolicitudListado; campana?: never }
    | { solicitud?: never; campana: IniciativaFila }
) & { onCancelar: (iniciativa: Encabezado) => void }) {
    const iniciativa = solicitud ?? campana;
    const detalle = show({ codigo: iniciativa.codigo });
    const puedeRevisar = solicitud?.puede_revisar;
    const destino = puedeRevisar
        ? mostrarAprobacion({ iniciativa: iniciativa.codigo })
        : detalle;
    const Titulo = campana ? 'h2' : 'h3';

    return (
        <Card className="relative h-full gap-0 py-0 transition-colors hover:border-primary/40">
            <div className="flex-1 p-4">
                <Titulo className="leading-snug font-semibold wrap-anywhere">
                    <Link
                        href={destino}
                        aria-label={
                            puedeRevisar
                                ? `Revisar ${iniciativa.nombre_actividad}`
                                : undefined
                        }
                        className="after:absolute after:inset-0 after:rounded-xl hover:underline focus-visible:outline-none focus-visible:after:ring-2 focus-visible:after:ring-ring"
                    >
                        {iniciativa.nombre_actividad}
                    </Link>
                </Titulo>
                <dl className="mt-3 grid gap-2 text-sm text-muted-foreground">
                    {iniciativa.proyecto && (
                        <div>
                            <dt className="sr-only">Proyecto</dt>
                            <dd className="flex items-start gap-2 wrap-anywhere">
                                <Folder
                                    aria-hidden="true"
                                    className="mt-0.5 size-4 shrink-0"
                                />
                                <span>{iniciativa.proyecto}</span>
                            </dd>
                        </div>
                    )}
                    {campana?.efemeride && (
                        <div>
                            <dt className="sr-only">Efeméride</dt>
                            <dd className="flex items-start gap-2 wrap-anywhere">
                                <CalendarDays
                                    aria-hidden="true"
                                    className="mt-0.5 size-4 shrink-0"
                                />
                                <span>{campana.efemeride}</span>
                            </dd>
                        </div>
                    )}
                    <div>
                        <dt className="sr-only">
                            {campana ? 'Registrado por' : 'Solicitante'}
                        </dt>
                        <dd className="flex items-start gap-2 wrap-anywhere">
                            <UserRound
                                aria-hidden="true"
                                className="mt-0.5 size-4 shrink-0"
                            />
                            <span>{iniciativa.persona ?? '—'}</span>
                        </dd>
                    </div>
                    <div className="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <dt className="flex items-center gap-2">
                            <CalendarClock
                                aria-hidden="true"
                                className="size-4 shrink-0"
                            />
                            {campana ? 'Fecha de la campaña' : 'Fecha límite'}
                        </dt>
                        <dd className="font-medium text-foreground">
                            {fechaVisible(
                                campana
                                    ? campana.fecha_ocurrencia
                                    : solicitud.fecha_limite,
                            )}
                        </dd>
                    </div>
                </dl>
                {campana && <SeguimientoCampana campana={campana} />}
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
                        aria-label={`Ver ${iniciativa.nombre_actividad}`}
                    >
                        <Eye aria-hidden="true" /> Ver
                    </Link>
                </Button>
                {iniciativa.puede_editar && (
                    <Button
                        asChild
                        variant="ghost"
                        size="sm"
                        className="relative z-10"
                    >
                        <Link
                            href={edit(iniciativa.id)}
                            aria-label={`Editar ${iniciativa.nombre_actividad}`}
                        >
                            <Pencil aria-hidden="true" /> Editar
                        </Link>
                    </Button>
                )}
                {iniciativa.puede_cancelar && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        className="relative z-10 text-destructive hover:text-destructive"
                        aria-label={`Cancelar ${iniciativa.nombre_actividad}`}
                        onClick={() => onCancelar(iniciativa)}
                    >
                        <XCircle aria-hidden="true" /> Cancelar
                    </Button>
                )}
            </div>
        </Card>
    );
}

function SeguimientoCampana({ campana }: { campana: IniciativaFila }) {
    return (
        <>
            <div className="mt-3 grid gap-2 border-t pt-3">
                <h3 className="text-sm font-medium">Avance de ejecución</h3>
                <AvanceEjecucion resumen={campana.resumen_ejecucion} />
            </div>
            {campana.trabajos.length > 0 && (
                <div className="mt-3 grid gap-2 border-t pt-3">
                    <h3 className="text-sm font-medium">Servicios y estados</h3>
                    <ul className="grid gap-2">
                        {campana.trabajos.map((trabajo) => (
                            <li key={trabajo.id} className="grid gap-1">
                                <p className="text-sm wrap-anywhere text-muted-foreground">
                                    {trabajo.servicio} · {trabajo.titulo}
                                </p>
                                <EstadosTrabajo trabajo={trabajo} />
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </>
    );
}
