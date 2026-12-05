import { Head, Link } from '@inertiajs/react';
import { EstadosTrabajo } from '@/components/Solicitudes/Iniciativas/EstadosTrabajo';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/solicitudes';
import type { IniciativaFila } from '@/types/Solicitudes/iniciativa';

type SolicitudReciente = Pick<
    IniciativaFila,
    'codigo' | 'nombre_actividad' | 'trabajos'
>;

export default function Dashboard({
    puedeVerSolicitudes,
    solicitudesRecientes,
}: {
    puedeVerSolicitudes: boolean;
    solicitudesRecientes: SolicitudReciente[];
}) {
    return (
        <main className="grid gap-5 p-4 sm:p-6">
            <Head title="Inicio" />
            <h1 className="text-2xl font-semibold">Inicio</h1>

            {puedeVerSolicitudes && (
                <section className="grid gap-4 rounded-xl border bg-card p-4">
                    <header className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold">
                            Mis solicitudes
                        </h2>
                        <Button variant="outline" asChild>
                            <Link href={index()}>
                                Ver todas mis solicitudes
                            </Link>
                        </Button>
                    </header>

                    {solicitudesRecientes.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Todavía no has registrado solicitudes.
                        </p>
                    ) : (
                        <ul className="divide-y">
                            {solicitudesRecientes.map((solicitud) => (
                                <li
                                    key={solicitud.codigo}
                                    className="grid gap-2 py-3"
                                >
                                    <Link
                                        href={show(solicitud.codigo)}
                                        className="font-medium hover:underline"
                                    >
                                        {solicitud.nombre_actividad}
                                    </Link>

                                    {solicitud.trabajos.map((trabajo) => (
                                        <div
                                            key={trabajo.id}
                                            className="flex flex-wrap items-center gap-2 text-sm"
                                        >
                                            <span>{trabajo.titulo}</span>
                                            <EstadosTrabajo trabajo={trabajo} />
                                        </div>
                                    ))}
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
