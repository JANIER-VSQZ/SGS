import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { formularioInicial } from '@/components/Solicitudes/Iniciativas/formulario-iniciativa';
import CorregirSolicitudAviso from '@/components/Solicitudes/Iniciativas/CorregirSolicitudAviso';
import HistorialRevisiones from '@/components/Solicitudes/Iniciativas/HistorialRevisiones';
import ResumenIniciativa from '@/components/Solicitudes/Iniciativas/ResumenIniciativa';
import EntregablesSolicitud from '@/components/Solicitudes/Trabajos/Entregables/EntregablesSolicitud';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { index, show } from '@/routes/solicitudes';
import type { EntregablesPorTrabajo } from '@/types/Solicitudes/entregable';
import type {
    Catalogos,
    IniciativaDetalle,
} from '@/types/Solicitudes/iniciativa';

export default function Show({
    iniciativa,
    catalogos,
    entregablesPorTrabajo,
}: {
    iniciativa: IniciativaDetalle;
    catalogos: Catalogos;
    entregablesPorTrabajo: EntregablesPorTrabajo[];
}) {
    useFlashToast();
    setLayoutProps({
        breadcrumbs: [
            { title: 'Mis Solicitudes', href: index() },
            {
                title: iniciativa.nombre_actividad,
                href: show(iniciativa.codigo),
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
                <Button size="sm" variant="outline" asChild>
                    <Link href={index()}>Volver a mis solicitudes</Link>
                </Button>
            </header>

            <CorregirSolicitudAviso iniciativa={iniciativa} />
            <HistorialRevisiones
                revisiones={iniciativa.revisiones}
                trabajos={iniciativa.trabajos}
                catalogos={catalogos}
            />
            <ResumenIniciativa
                formulario={formularioInicial(catalogos, iniciativa)}
                catalogos={catalogos}
                persona={{
                    nombre: iniciativa.persona,
                    empleado: iniciativa.empleado,
                }}
                registro={iniciativa}
                ejecucion={iniciativa.resumen_ejecucion}
            />
            <EntregablesSolicitud
                iniciativa={iniciativa.codigo}
                trabajos={entregablesPorTrabajo}
            />
        </main>
    );
}
