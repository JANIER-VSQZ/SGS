import { Head, Link } from '@inertiajs/react';
import { EstadoAprobacion } from '@/components/Solicitudes/EstadosTrabajo';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/solicitudes';
import type { IniciativaFila } from '@/types/Solicitudes/iniciativa';


type SolicitudReciente = Pick<
    IniciativaFila,
    'codigo' | 'nombre_actividad'> & {
        fecha_envio: string;
        estados_aprobacion: string[];
    };

export default function Dashboard({
    misSolicitudes,
    zonaHoraria,
}: {
    misSolicitudes: SolicitudReciente[] | null;
    zonaHoraria: string;
}) {
    return (
        <main className='grid gap-5 p-4 sm:p-6'>
            <Head title='Inicio'/>
            <h1 className='text-2xl font-semibold'>Inicio</h1>
            {misSolicitudes !== null && (
                <section className='grid gap-4 rounded-xl border bg-card p-4'>
                    <header className='flex flex-wrap items-center justify-between gap-3'>
                        <h2 className='text-lg font-semibold'>
                            Mis Solicitudes
                        </h2>
                        <Button variant = 'outline' asChild>
                            <Link href={index()}>
                                Ver todas mis solictudes
                            </Link>
                        </Button>
                    </header>
                    {misSolicitudes.length === 0 ? (
                        <p className='text-sm text-muted-foreground'>
                            Todavía no has registrado solicitudes.
                        </p>
                    ):(
                        <ul className='divide-y'>
                            {misSolicitudes.map((solicitud) =>(
                                <li key = {solicitud.codigo} className='grid gap-2 py-3'>
                                    <Link
                                        href={show(solicitud.codigo)}
                                        className = 'font-medium hover:underline'
                                    >
                                        {solicitud.nombre_actividad}
                                    </Link>

                                    <time
                                        dateTime={solicitud.fecha_envio}
                                        className='text-sm text-muted-foregroud'
                                    >
                                        {fechaVisible(solicitud.fecha_envio, {
                                            dateStyle: 'medium',
                                            timeZone: zonaHoraria,
                                        })}
                                    </time>
                                    <div className='flex flex-wrap gap-2'>
                                        {solicitud.estados_aprobacion.map(
                                            (estado) => (
                                                <EstadoAprobacion
                                                    key={estado}
                                                    estado = {estado}
                                                />
                                            )
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}
        </main>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Inicio', href: dashboard() }],
};
