import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Pencil, XCircle } from 'lucide-react';
import { useState } from 'react';
import HistorialEventos from '@/components/Solicitudes/HistorialEventos';
import CancelarIniciativaDialog from '@/components/Solicitudes/Iniciativas/CancelarIniciativaDialog';
import CorregirSolicitudAviso from '@/components/Solicitudes/Iniciativas/CorregirSolicitudAviso';
import { formularioInicial } from '@/components/Solicitudes/Iniciativas/formulario-iniciativa';
import HistorialRevisiones from '@/components/Solicitudes/Iniciativas/HistorialRevisiones';
import ResumenIniciativa from '@/components/Solicitudes/Iniciativas/ResumenIniciativa';
import RevisionSolicitudDetalle from '@/components/Solicitudes/Iniciativas/RevisionSolicitudDetalle';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { edit, index, show } from '@/routes/iniciativas';
import { index as planificaciones } from '@/routes/planificaciones';
import { todas } from '@/routes/solicitudes';
import { show as mostrarAprobacion } from '@/routes/solicitudes/aprobaciones';
import type {
    Catalogos,
    IniciativaDetalle,
} from '@/types/Solicitudes/iniciativa';

export default function Show({
    iniciativa,
    catalogos,
    evaluacion,
    trabajosAccesibles,
}: {
    iniciativa: IniciativaDetalle;
    catalogos: Catalogos;
    trabajosAccesibles?: number[];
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
        ? { title: 'Todas las solicitudes', href: todas() }
        : esPlanificacion
          ? { title: 'Campañas', href: planificaciones() }
          : { title: 'Iniciativas comunicacionales', href: index() };
    setLayoutProps({
        breadcrumbs: [
            listado,
            {
                title: iniciativa.nombre_actividad,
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
                                ? 'Cancelar campaña'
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
                        ejecucion={iniciativa.resumen_ejecucion}
                        trabajosAccesibles={trabajosAccesibles}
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
                    <HistorialEventos
                        titulo="Observaciones registradas"
                        eventos={iniciativa.comentarios}
                    />
                    <HistorialEventos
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
