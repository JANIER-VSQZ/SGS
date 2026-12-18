import { Link } from '@inertiajs/react';
import { EstadoAprobacion } from '@/components/Solicitudes/EstadosTrabajo';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import { corregir, index, show } from '@/routes/solicitudes';
import type { SolicitudDashboard } from '@/types/dashboard';

export default function MisSolicitudes({
    solicitudes,
    zonaHoraria,
}: {
    solicitudes: SolicitudDashboard[];
    zonaHoraria: string;
}) {
    return (
        <section
            aria-labelledby="titulo-mis-solicitudes"
            className="grid min-w-0 gap-3 rounded-xl border bg-card p-4 text-card-foreground"
        >
            <header className="flex flex-wrap items-center justify-between gap-3">
                <h2
                    id="titulo-mis-solicitudes"
                    className="text-lg font-semibold"
                >
                    Mis solicitudes
                </h2>
                <Button asChild size="sm" variant="outline">
                    <Link href={index()}>Ver todas mis solicitudes</Link>
                </Button>
            </header>

            {solicitudes.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Todavía no has registrado solicitudes.
                </p>
            ) : (
                <ul className="divide-y">
                    {solicitudes.map((solicitud) => (
                        <li
                            key={solicitud.codigo}
                            className="flex flex-wrap items-start justify-between gap-3 py-3"
                        >
                            <div className="grid min-w-0 flex-1 gap-2">
                                <h3 className="text-sm font-medium wrap-anywhere">
                                    <Link
                                        href={show(solicitud.codigo)}
                                        className="rounded-sm hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                                    >
                                        {solicitud.nombre_actividad}
                                    </Link>
                                </h3>

                                <p className="text-sm text-muted-foreground">
                                    Enviada{' '}
                                    <time dateTime={solicitud.fecha_envio}>
                                        {fechaVisible(solicitud.fecha_envio, {
                                            dateStyle: 'medium',
                                            timeZone: zonaHoraria,
                                        })}
                                    </time>
                                </p>

                                {solicitud.estados_aprobacion.length > 0 && (
                                    <div className="flex flex-wrap gap-1.5">
                                        {solicitud.estados_aprobacion.map(
                                            (estado) => (
                                                <EstadoAprobacion
                                                    key={estado}
                                                    estado={estado}
                                                />
                                            ),
                                        )}
                                    </div>
                                )}
                            </div>

                            {solicitud.puede_corregir && (
                                <Button asChild size="sm" variant="outline">
                                    <Link
                                        href={corregir(solicitud.codigo)}
                                        aria-label={
                                            'Corregir ' +
                                            solicitud.nombre_actividad
                                        }
                                    >
                                        Corregir
                                    </Link>
                                </Button>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
