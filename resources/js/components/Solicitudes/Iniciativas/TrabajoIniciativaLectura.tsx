import { Link } from '@inertiajs/react';
import { ArrowRight, ChevronRight, MessageSquarePlus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { show as mostrarTrabajo } from '@/routes/trabajos';
import type {
    Catalogos,
    Servicio,
    TrabajoDetalle,
    TrabajoFormulario,
} from '@/types/Solicitudes/iniciativa';
import { EstadosTrabajo } from '../EstadosTrabajo';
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
}) {
    const observador =
        detalle &&
        ['pendiente', 'en_revision'].includes(detalle.estado_aprobacion ?? '')
            ? observar
            : undefined;
    const cuerpo = (
        <>
            {puedeAbrirTrabajo && detalle && (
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
            {observador && detalle && (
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
                    <MessageSquarePlus /> Observar trabajo
                </Button>
            )}
            <CamposLectura
                campos={camposTrabajo(catalogos).filter(
                    (campo) => campo.nombre !== 'titulo',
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
