import { Link } from '@inertiajs/react';
import { ArrowRight, ChevronDown, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import { show as mostrarTrabajo } from '@/routes/trabajos';
import type {
    Catalogos,
    SeguimientoTrabajo,
    Servicio,
    TrabajoDetalle,
    TrabajoFormulario,
} from '@/types/Solicitudes/iniciativa';
import {
    EstadoAprobacion,
    EstadoEjecucion,
    EstadosTrabajo,
} from '../EstadosTrabajo';
import { CamposLectura } from './Campos';
import { camposTrabajo } from './campos-iniciativa';
import type { DestinoRevision } from './campos-revision';
import DetalleTrabajoLectura from './DetalleTrabajoLectura';
import SeccionAdjuntosLectura from './SeccionAdjuntosLectura';

export default function TrabajoIniciativaLectura({
    trabajo,
    servicio,
    detalle,
    catalogos,
    iniciativa,
    descargaTrabajo,
    observar,
    puedeAbrirTrabajo,
    compacto,
    ficha,
}: {
    trabajo: TrabajoFormulario;
    servicio?: Servicio;
    detalle?: TrabajoDetalle;
    catalogos: Catalogos;
    iniciativa?: number;
    descargaTrabajo?: string;
    observar?: (destino: DestinoRevision) => void;
    puedeAbrirTrabajo?: boolean;
    compacto: boolean;
    ficha?: {
        abierta: boolean;
        seguimiento?: SeguimientoTrabajo;
        mostrarAprobacion: boolean;
    };
}) {
    const observador =
        detalle &&
        ['pendiente', 'en_revision'].includes(detalle.estado_aprobacion ?? '')
            ? observar
            : undefined;
    const botonObservar = observador && detalle && (
        <Button
            type="button"
            variant="outline"
            size="sm"
            className="justify-self-start"
            onClick={() =>
                observador({
                    tipo: 'trabajo',
                    trabajo_id: detalle.id,
                    servicio: servicio?.codigo,
                    etiqueta: detalle.titulo,
                })
            }
        >
            Observar trabajo
        </Button>
    );
    const cuerpo = (
        <>
            {!ficha && puedeAbrirTrabajo && detalle && (
                <Button
                    variant="outline"
                    size="sm"
                    className="justify-self-start"
                    asChild
                >
                    <Link
                        href={mostrarTrabajo({ trabajo: detalle.codigo })}
                        aria-label={`Abrir trabajo ${detalle.titulo}`}
                    >
                        Abrir trabajo <ArrowRight aria-hidden="true" />
                    </Link>
                </Button>
            )}
            {!ficha && botonObservar}
            <CamposLectura
                campos={camposTrabajo(catalogos, servicio?.codigo).filter(
                    (campo) =>
                        campo.nombre !== 'titulo' &&
                        (!ficha ||
                            ficha.seguimiento ||
                            campo.nombre !== 'fecha_entrega_solicitada'),
                )}
                valores={trabajo.valores}
                compacto={compacto}
            />
            <DetalleTrabajoLectura
                catalogos={catalogos}
                codigo={servicio?.codigo}
                trabajo={trabajo}
                compacto={compacto}
            />
            {detalle?.motivo_cancelacion && (
                <p className="text-sm wrap-break-word whitespace-pre-wrap">
                    <span className="font-medium">Motivo de cancelación</span> ·{' '}
                    {detalle.motivo_cancelacion}
                </p>
            )}
            {detalle?.motivo_rechazo && (
                <p className="text-sm wrap-break-word whitespace-pre-wrap">
                    <span className="font-medium">Motivo de rechazo</span> ·{' '}
                    {detalle.motivo_rechazo}
                </p>
            )}
            <SeccionAdjuntosLectura
                lecturaTrabajo
                adjuntos={trabajo.adjuntos}
                iniciativa={iniciativa}
                descargaTrabajo={descargaTrabajo}
                observar={observador}
                trabajo={detalle}
                compacto={compacto}
            />
        </>
    );
    if (ficha) {
        const { seguimiento } = ficha;
        const muestraEjecucion =
            detalle?.estado_aprobacion === 'aceptada' &&
            Boolean(detalle.estado_ejecucion);

        return (
            <details className="group rounded-lg border" open={ficha.abierta}>
                <summary className="grid cursor-pointer list-none grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3 gap-y-2 rounded-lg px-4 py-3 hover:bg-muted/40 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring sm:grid-cols-[minmax(0,1fr)_auto_auto] [&::-webkit-details-marker]:hidden">
                    <span className="col-start-1 row-start-1 min-w-0">
                        <span className="block leading-snug font-semibold wrap-anywhere">
                            {detalle?.titulo ?? trabajo.valores.titulo}
                        </span>
                        <span className="mt-0.5 block text-sm wrap-anywhere text-muted-foreground">
                            {servicio?.nombre ?? detalle?.servicio}
                        </span>
                    </span>
                    {detalle && (
                        <span className="col-start-1 row-start-2 inline-flex flex-wrap gap-1.5 sm:col-start-2 sm:row-start-1">
                            {(ficha.mostrarAprobacion || !muestraEjecucion) && (
                                <EstadoAprobacion
                                    estado={detalle.estado_aprobacion}
                                />
                            )}
                            {muestraEjecucion && (
                                <EstadoEjecucion
                                    estado={detalle.estado_ejecucion}
                                />
                            )}
                        </span>
                    )}
                    <ChevronDown
                        aria-hidden="true"
                        className="col-start-2 row-start-1 size-4 shrink-0 text-muted-foreground group-open:rotate-180 sm:col-start-3"
                    />
                </summary>
                <div className="grid gap-3 border-t px-4 py-3">
                    <dl className="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                        {seguimiento && (
                            <div className="min-w-0">
                                <dt className="text-xs text-muted-foreground">
                                    Responsable
                                </dt>
                                <dd className="mt-0.5 font-medium wrap-anywhere">
                                    {seguimiento.responsable ?? 'Sin asignar'}
                                </dd>
                            </div>
                        )}
                        <div>
                            <dt className="text-xs text-muted-foreground">
                                {seguimiento
                                    ? 'Fecha límite'
                                    : 'Fecha solicitada'}
                            </dt>
                            <dd className="mt-0.5 font-medium">
                                {fechaVisible(
                                    seguimiento?.fecha_limite ??
                                        trabajo.valores
                                            .fecha_entrega_solicitada,
                                )}
                            </dd>
                        </div>
                    </dl>
                    <div className="flex flex-wrap items-baseline gap-x-4 gap-y-2">
                        {puedeAbrirTrabajo && detalle && (
                            <Link
                                href={mostrarTrabajo({
                                    trabajo: detalle.codigo,
                                })}
                                className="rounded-sm text-sm font-semibold text-green-dark underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-ring"
                                aria-label={`Ver trabajo ${detalle.titulo}`}
                            >
                                Ver trabajo
                            </Link>
                        )}
                        {botonObservar}
                        <details className="text-sm open:basis-full">
                            <summary className="w-fit cursor-pointer rounded-sm font-medium text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring">
                                Datos del trabajo
                            </summary>
                            <div className="mt-3 grid gap-3 border-t pt-3">
                                {cuerpo}
                            </div>
                        </details>
                    </div>
                </div>
            </details>
        );
    }

    if (!compacto) {
        return (
            <article className="grid gap-4 rounded-lg border p-4 sm:p-5">
                <div className="grid gap-1">
                    <h4 className="font-medium">{trabajo.valores.titulo}</h4>
                    <p className="text-sm text-muted-foreground">
                        {servicio?.nombre}
                    </p>
                </div>
                {cuerpo}
            </article>
        );
    }

    return (
        <details className="group" open={observador ? true : undefined}>
            <summary className="flex min-h-12 cursor-pointer list-none flex-wrap items-center gap-x-2 gap-y-1 rounded-sm px-3 py-2 hover:bg-muted/50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring sm:px-4 [&::-webkit-details-marker]:hidden">
                <ChevronRight
                    aria-hidden="true"
                    className="size-4 shrink-0 text-muted-foreground group-open:rotate-90"
                />
                <span className="min-w-0 flex-1 basis-40">
                    <span className="block text-sm font-medium wrap-anywhere">
                        {trabajo.valores.titulo}
                    </span>
                    <span className="block text-xs wrap-anywhere text-muted-foreground">
                        {servicio?.nombre}
                    </span>
                </span>
                {detalle && <EstadosTrabajo trabajo={detalle} />}
            </summary>
            <div className="grid gap-2.5 border-t bg-muted/20 px-3 py-2.5 sm:px-4">
                {cuerpo}
            </div>
        </details>
    );
}
