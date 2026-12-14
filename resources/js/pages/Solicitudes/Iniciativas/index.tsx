import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import CancelarIniciativaDialog from '@/components/Solicitudes/Iniciativas/CancelarIniciativaDialog';
import FiltrosIniciativas from '@/components/Solicitudes/Iniciativas/FiltrosIniciativas';
import TablaIniciativas from '@/components/Solicitudes/Iniciativas/TablaIniciativas';
import TarjetasSolicitudes from '@/components/Solicitudes/Iniciativas/TarjetasSolicitudes';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { create, index } from '@/routes/iniciativas';
import {
    create as crearPlanificacion,
    index as planificaciones,
} from '@/routes/planificaciones';
import {
    create as crearSolicitud,
    index as misSolicitudes,
    todas,
} from '@/routes/solicitudes';
import type { Encabezado, ListadoProps } from '@/types/Solicitudes/iniciativa';

export default function Index(props: ListadoProps) {
    const {
        filtros,
        proyectos,
        servicios,
        solicitantes,
        puedeCrear,
        soloPlanificaciones,
        navegacionSolicitudes,
    } = props;
    const [cancelacion, setCancelacion] = useState<Encabezado | null>(null);
    useFlashToast();
    const soloSolicitudes = Boolean(navegacionSolicitudes);
    const listado = soloSolicitudes
        ? todas
        : soloPlanificaciones
          ? planificaciones
          : index;
    const alta = soloSolicitudes
        ? crearSolicitud
        : soloPlanificaciones
          ? crearPlanificacion
          : create;
    const titulo = soloSolicitudes
        ? 'Todas las solicitudes'
        : soloPlanificaciones
          ? 'Campañas'
          : 'Iniciativas comunicacionales';
    const filtrado = Object.values(filtros).some(Boolean);
    setLayoutProps({
        breadcrumbs: [
            {
                title: titulo,
                href: listado(),
            },
        ],
    });

    return (
        <main className="flex min-w-0 flex-col gap-6 p-4 sm:p-6">
            <Head title={titulo} />
            <header className="flex flex-wrap items-center justify-between gap-3">
                <div className="grid gap-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {titulo}
                    </h1>
                    {!soloSolicitudes && (
                        <p className="text-sm text-muted-foreground">
                            {soloPlanificaciones
                                ? 'Organiza las actividades y los servicios del equipo de Comunicaciones.'
                                : 'Consulta y gestiona las iniciativas comunicacionales.'}
                        </p>
                    )}
                </div>
                <div className="flex flex-wrap gap-2">
                    {navegacionSolicitudes?.puedeVerPropias && (
                        <Button asChild variant="outline">
                            <Link href={misSolicitudes()}>Mis solicitudes</Link>
                        </Button>
                    )}
                    {puedeCrear && (
                        <Button asChild>
                            <Link href={alta()}>
                                <Plus />{' '}
                                {soloSolicitudes
                                    ? 'Nueva solicitud'
                                    : soloPlanificaciones
                                      ? 'Nueva campaña'
                                      : 'Registrar iniciativa'}
                            </Link>
                        </Button>
                    )}
                </div>
            </header>
            <section
                className="min-w-0 rounded-xl border bg-card"
                aria-label={titulo}
            >
                <FiltrosIniciativas
                    key={JSON.stringify([listado().url, filtros])}
                    filtros={filtros}
                    proyectos={proyectos}
                    servicios={servicios}
                    solicitantes={solicitantes}
                    soloPlanificaciones={soloPlanificaciones}
                    soloSolicitudes={soloSolicitudes}
                    rutaListado={listado}
                />
                {props.navegacionSolicitudes ? (
                    <TarjetasSolicitudes
                        solicitudes={props.iniciativas}
                        filtrado={filtrado}
                        onCancelar={setCancelacion}
                    />
                ) : (
                    <TablaIniciativas
                        iniciativas={props.iniciativas}
                        soloPlanificaciones={soloPlanificaciones}
                        filtrado={filtrado}
                        onCancelar={setCancelacion}
                    />
                )}
            </section>
            {cancelacion && (
                <CancelarIniciativaDialog
                    iniciativa={cancelacion}
                    cerrar={() => setCancelacion(null)}
                />
            )}
        </main>
    );
}
