import { Head, Link, usePage } from '@inertiajs/react';
import { EstadoAprobacion } from '@/components/Solicitudes/EstadosTrabajo';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/solicitudes';
import AccesosRapidos from '@/components/Dashboard/AccesosRapidos';
import ActividadReciente from '@/components/Dashboard/ActividadReciente';
import Bienvenida from '@/components/Dashboard/Bienvenida';
import EstadoTrabajos from '@/components/Dashboard/EstadoTrabajos';
import MisSolicitudes from '@/components/Dashboard/MisSolicitudes';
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
        <main className='grid gap-5 p-4 sm:p-6'>
            <Head title='Inicio' />
            <h1 className='text-2xl font-semibold'>Inicio</h1>
            <Bienvenida nombre={auth.user.name} fechaActual={fechaActual} />
            <AccesosRapidos accesosRapidos={accesosRapidos} />

            {(hayPanelPrincipal || hayPanelSecundario) && (
                <div
                    className={cn(
                        'grid min-w-0 items-start gap-5',
                        hayPanelPrincipal &&
                            hayPanelSecundario &&
                            'lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]'
                    )}
                >
                    {hayPanelPrincipal && (
                        <div className='grid min-w-0 gap-5'>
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

                            {misTrabajos !== null && (
                                <MisTrabajos trabajos={misTrabajos} zonaHoraria={zonaHoraria} />
                            )}

                            {misSolicitudes !== null && (
                                <MisSolicitudes
                                    solicitudes={misSolicitudes}
                                    zonaHoraria={zonaHoraria}
                                />
                            )}
                        </div>
                    )}

                    {hayPanelSecundario && (
                        <aside aria-label='Resumen y actividad' className='grid min-w-0 gap-5'>
                            {estadoTrabajos !== null && (
                                <EstadoTrabajos estadisticas={estadoTrabajos} />
                            )}
                            {actividadReciente !== null && (
                                <ActividadReciente
                                    eventos={actividadReciente}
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
