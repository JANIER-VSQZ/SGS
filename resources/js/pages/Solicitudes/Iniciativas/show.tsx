import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Pencil, XCircle } from 'lucide-react';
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
        <section className="grid gap-2 rounded-lg border p-4 sm:p-5">
            <h2 className="font-semibold">{titulo}</h2>
            <ul className="divide-y">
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
        </section>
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
        <main className="flex min-w-0 flex-col gap-5 p-4 sm:p-6">
            <Head title={iniciativa.nombre_actividad} />
            <header className="flex flex-wrap items-start justify-between gap-3">
                <div className="grid gap-1">
                    <p className="text-xs wrap-anywhere text-muted-foreground">
                        {iniciativa.codigo}
                    </p>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {iniciativa.nombre_actividad}
                    </h1>
                </div>
                <div className="flex flex-wrap gap-2">
                    {!evaluacion && iniciativa.puede_editar && (
                        <Button variant="outline" asChild>
                            <Link href={edit(iniciativa.id)}>
                                <Pencil /> Editar
                            </Link>
                        </Button>
                    )}
                    {!evaluacion && iniciativa.puede_cancelar && (
                        <Button
                            type="button"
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
            <Eventos
                titulo="Observaciones registradas"
                eventos={iniciativa.comentarios}
            />
            <Eventos titulo="Historial" eventos={iniciativa.historial} />
            {!evaluacion && confirmar && (
                <CancelarIniciativaDialog
                    iniciativa={iniciativa}
                    cerrar={() => setConfirmar(false)}
                />
            )}
        </main>
    );
}
