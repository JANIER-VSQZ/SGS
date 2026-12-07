import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Pencil, XCircle } from 'lucide-react';
import { useState } from 'react';
import CancelarIniciativaDialog from '@/components/Solicitudes/Iniciativas/CancelarIniciativaDialog';
import EventosIniciativa from '@/components/Solicitudes/Iniciativas/EventosIniciativa';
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
    IniciativaDetalle,
} from '@/types/Solicitudes/iniciativa';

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
                    <EventosIniciativa
                        titulo="Observaciones registradas"
                        eventos={iniciativa.comentarios}
                    />
                    <EventosIniciativa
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
