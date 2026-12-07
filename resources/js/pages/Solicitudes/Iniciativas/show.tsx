import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ChevronRight, Pencil, XCircle } from 'lucide-react';
import { useState } from 'react';
import CancelarIniciativaDialog from '@/components/Solicitudes/Iniciativas/CancelarIniciativaDialog';
import { fechaVisible } from '@/components/Solicitudes/Iniciativas/campos-iniciativa';
import { formularioInicial } from '@/components/Solicitudes/Iniciativas/formulario-iniciativa';
import ResumenIniciativa from '@/components/Solicitudes/Iniciativas/ResumenIniciativa';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { edit, index, show } from '@/routes/iniciativas';
import { index as planificaciones } from '@/routes/planificaciones';
import RevisionSolicitudDetalle from '@/components/Solicitudes/Iniciativas/RevisionSolicitudDetalle';
import CorregirSolicitudAviso from '@/components/Solicitudes/Iniciativas/CorregirSolicitudAviso';
import HistorialRevisiones from '@/components/Solicitudes/Iniciativas/HistorialRevisiones';
import {
    index as aprobaciones,
    show as mostrarAprobacion,
} from '@/routes/solicitudes/aprobaciones';
import type {
    Catalogos,
    EventoIniciativa,
    IniciativaDetalle,
} from '@/types/Solicitudes/iniciativa';

function Eventos({
    titulo,
    eventos,
}: {
    titulo: string;
    eventos: EventoIniciativa[];
}) {
    if (eventos.length === 0) {
        return null;
    }
    return (
        <details className="group rounded-lg border bg-card">
            <summary className="flex min-h-10 cursor-pointer list-none items-center gap-2 rounded-sm px-3 text-sm font-medium hover:bg-muted/50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring sm:px-4 [&::-webkit-details-marker]:hidden">
                <ChevronRight
                    aria-hidden="true"
                    className="size-4 shrink-0 text-muted-foreground group-open:rotate-90"
                />
                <span>{titulo}</span>
                <span className="text-xs font-normal text-muted-foreground">
                    ({eventos.length})
                </span>
            </summary>
            <ul className="divide-y border-t px-3 sm:px-4">
                {eventos.map((evento) => (
                    <li key={evento.id} className="grid gap-1 py-2 text-sm">
                        <p className="wrap-break-word whitespace-pre-wrap">
                            {evento.descripcion}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {evento.persona} · {fechaVisible(evento.fecha)}
                        </p>
                    </li>
                ))}
            </ul>
        </details>
    );
}

export default function Show({
    iniciativa,
    catalogos,
    evaluacion,
}: {
    iniciativa: IniciativaDetalle;
    catalogos: Catalogos;
    evaluacion?: {
        version: number;
        cantidad: number;
        puedeSolicitarCambios: boolean;
    };
}) {
    const [confirmar, setConfirmar] = useState(false);
    const esPlanificacion = iniciativa.origen === 'planificacion';
    useFlashToast();
    const listado = evaluacion
        ? { title: 'Aprobación de solicitudes', href: aprobaciones() }
        : esPlanificacion
          ? { title: 'Planificaciones', href: planificaciones() }
          : { title: 'Iniciativas comunicacionales', href: index() };
    setLayoutProps({
        breadcrumbs: [
            listado,
            {
                title: iniciativa.codigo,
                href: evaluacion
                    ? mostrarAprobacion({ iniciativa: iniciativa.codigo })
                    : show({ codigo: iniciativa.codigo }),
            },
        ],
    });

    return (
        <main className="grid min-w-0 gap-3 p-3 sm:px-5 sm:py-4">
            <Head title={iniciativa.nombre_actividad} />
            <header className="flex flex-wrap items-center justify-between gap-2 pb-1">
                <div className="min-w-0">
                    <p className="text-xs wrap-anywhere text-muted-foreground">
                        {iniciativa.codigo}
                    </p>
                    <h1 className="text-xl font-semibold tracking-tight wrap-anywhere sm:text-2xl">
                        {iniciativa.nombre_actividad}
                    </h1>
                </div>
                <div className="flex flex-wrap gap-2">
                    {!evaluacion && iniciativa.puede_editar && (
                        <Button size="sm" variant="outline" asChild>
                            <Link href={edit(iniciativa.id)}>
                                <Pencil /> Editar
                            </Link>
                        </Button>
                    )}
                    {!evaluacion && iniciativa.puede_cancelar && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => setConfirmar(true)}
                        >
                            <XCircle />{' '}
                            {esPlanificacion
                                ? 'Cancelar planificación'
                                : 'Cancelar iniciativa'}
                        </Button>
                    )}
                </div>
            </header>
            {evaluacion ? (
                <RevisionSolicitudDetalle
                    key={iniciativa.codigo}
                    formulario={formularioInicial(catalogos, iniciativa)}
                    iniciativa={iniciativa}
                    catalogos={catalogos}
                    evaluacion={evaluacion}
                />
            ) : (
                <>
                    <CorregirSolicitudAviso iniciativa={iniciativa} />
                    <ResumenIniciativa
                        formulario={formularioInicial(catalogos, iniciativa)}
                        catalogos={catalogos}
                        persona={{
                            nombre: iniciativa.persona,
                            empleado: iniciativa.empleado,
                        }}
                        registro={iniciativa}
                    />
                    <HistorialRevisiones
                        revisiones={iniciativa.revisiones}
                        trabajos={iniciativa.trabajos}
                        catalogos={catalogos}
                    />
                </>
            )}
            {(iniciativa.comentarios.length > 0 ||
                iniciativa.historial.length > 0) && (
                <div className="grid items-start gap-2 lg:grid-cols-[repeat(auto-fit,minmax(18rem,1fr))]">
                    <Eventos
                        titulo="Observaciones registradas"
                        eventos={iniciativa.comentarios}
                    />
                    <Eventos
                        titulo="Historial"
                        eventos={iniciativa.historial}
                    />
                </div>
            )}
            {!evaluacion && confirmar && (
                <CancelarIniciativaDialog
                    iniciativa={iniciativa}
                    cerrar={() => setConfirmar(false)}
                />
            )}
        </main>
    );
}
