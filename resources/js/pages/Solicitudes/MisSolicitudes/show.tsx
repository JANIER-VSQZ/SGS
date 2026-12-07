import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { formularioInicial } from '@/components/Solicitudes/Iniciativas/formulario-iniciativa';
import CorregirSolicitudAviso from '@/components/Solicitudes/Iniciativas/CorregirSolicitudAviso';
import HistorialRevisiones from '@/components/Solicitudes/Iniciativas/HistorialRevisiones';
import ResumenIniciativa from '@/components/Solicitudes/Iniciativas/ResumenIniciativa';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { index, show } from '@/routes/solicitudes';
import type {
    Catalogos,
    IniciativaDetalle,
} from '@/types/Solicitudes/iniciativa';

export default function Show({
    iniciativa,
    catalogos,
}: {
    iniciativa: IniciativaDetalle;
    catalogos: Catalogos;
}) {
    useFlashToast();
    setLayoutProps({
        breadcrumbs: [
            { title: 'Mis Solicitudes', href: index() },
            { title: iniciativa.codigo, href: show(iniciativa.codigo) },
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
            />
        </main>
    );
}
