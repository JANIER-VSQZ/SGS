import { Head, usePage } from '@inertiajs/react';
import { dashboard } from '@/routes';
import AccesosRapidos from '@/components/Dashboard/AccesosRapidos';
import Bienvenida from '@/components/Dashboard/Bienvenida';
import EstadoTrabajos from '@/components/Dashboard/EstadoTrabajos';
import MisTrabajos from '@/components/Dashboard/MisTrabajos';
import ProximasActividades from '@/components/Dashboard/ProximasActividades';
import RequiereAtencion from '@/components/Dashboard/RequiereAtencion';
import { cn } from '@/lib/utils';
import type { DashboardProps } from '@/types/dashboard';

export default function Dashboard({
    fechaActual,
    accesosRapidos,
    requiereAtencion,
    proximasActividades,
    misTrabajos,
    misSolicitudes,
    estadoTrabajos,
    actividadReciente,
    zonaHoraria,
}: DashboardProps) {
    const { auth } = usePage().props;
    const hayPanelPrincipal = [
        requiereAtencion,
        proximasActividades,
        misTrabajos,
        misSolicitudes,
    ].some((panel) => panel !== null);
    const hayPanelSecundario =
        estadoTrabajos !== null || actividadReciente !== null;
    return (
        <main className="grid gap-5 p-4 sm:p-6">
            <Head title="Inicio" />
            <h1 className="text-2xl font-semibold">Inicio</h1>
            <Bienvenida nombre={auth.user.name} fechaActual={fechaActual} />
            <AccesosRapidos accesosRapidos={accesosRapidos} />

            {(hayPanelPrincipal || hayPanelSecundario) && (
                <div
                    className={cn(
                        'grid min-w-0 items-start gap-5',
                        hayPanelPrincipal &&
                            hayPanelSecundario &&
                            'lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]',
                    )}
                >
                    {hayPanelPrincipal && (
                        <div className="grid min-w-0 gap-5">
                            {requiereAtencion !== null && (
                                <RequiereAtencion
                                    atencion={requiereAtencion}
                                    zonaHoraria={zonaHoraria}
                                />
                            )}

                            {proximasActividades !== null && (
                                <ProximasActividades
                                    agenda={proximasActividades}
                                    zonaHoraria={zonaHoraria}
                                />
                            )}
                        </div>
                    )}

                    {hayPanelSecundario && (
                        <aside
                            aria-label="Resumen y actividad"
                            className="grid min-w-0 gap-5"
                        >
                            {estadoTrabajos !== null && (
                                <EstadoTrabajos estadisticas={estadoTrabajos} />
                            )}
                            {misTrabajos !== null && (
                                <MisTrabajos
                                    trabajos={misTrabajos}
                                    zonaHoraria={zonaHoraria}
                                />
                            )}
                        </aside>
                    )}
                </div>
            )}
        </main>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Inicio', href: dashboard() }],
};
