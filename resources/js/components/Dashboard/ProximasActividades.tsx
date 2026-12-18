import { Link } from '@inertiajs/react';
import {
    estadosCalendario,
    tiposCalendario,
} from '@/components/Solicitudes/Calendario/opciones-calendario';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import type { AgendaDashboard } from '@/types/dashboard';

export default function proximasActividades({
    agenda,
    zonaHoraria,
}: {
    agenda: AgendaDashboard;
    zonaHoraria: string;
}) {
    const etiquetaPlazo =
        agenda.url_calendario === null
            ? 'Plazo solicitado'
            : 'Plazo de trabajo';

    const mostrarFecha = (fecha: string, diaCompleto: boolean) =>
        fechaVisible(
            fecha,
            diaCompleto
                ? { dateStyle: 'medium', timeZone: 'UTC' }
                : {
                      dateStyle: 'medium',
                      timeStyle: 'short',
                      timeZone: zonaHoraria,
                  },
        );

    return (
        <section
            aria-labelledby="titulo-proximas-actividades"
            className="grid min-w-0 gap-3 rounded-xl border bg-card p-4 text-card-foreground"
        >
            <header className="flex flex-wrap items-start justify-between gap-3">
                <div className="space-y-1">
                    <h2
                        id="titulo-proximas-actividades"
                        className="text-lg font-semibold"
                    >
                        Próximas actividades
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Hoy y los próximos seis días
                    </p>
                </div>

                {agenda.url_calendario !== null && (
                    <Button asChild size="sm" variant="outline">
                        <Link href={agenda.url_calendario}>Ver calendario</Link>
                    </Button>
                )}
            </header>

            {agenda.eventos.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    No hay actividades previstas en este periodo
                </p>
            ) : (
                <ul className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    {agenda.eventos.map((evento) => {
                        const estado = estadosCalendario.find(
                            ({ id }) => id === evento.estado,
                        );
                        const tipo =
                            evento.tipo === 'trabajo'
                                ? etiquetaPlazo
                                : tiposCalendario[evento.tipo].nombre;
                        return (
                            <li
                                key={evento.id}
                                className="grid gap-2 rounded border-1 p-2 py-3"
                            >
                                <h3 className="font-medum text-sm wrap-anywhere">
                                    <Link
                                        href={evento.url_origen}
                                        className="rounded-sm hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                                    >
                                        {evento.titulo}
                                    </Link>
                                </h3>

                                <p className="text-sm text-muted-foreground">
                                    <time dateTime={evento.inicio}>
                                        {mostrarFecha(
                                            evento.inicio,
                                            evento.dia_completo,
                                        )}
                                    </time>
                                    {evento.fin !== null && (
                                        <>
                                            {' hasta '}
                                            <time datatype={evento.fin}>
                                                {mostrarFecha(
                                                    evento.fin,
                                                    evento.dia_completo,
                                                )}
                                            </time>
                                        </>
                                    )}

                                    {evento.dia_completo && ' · Todo el día'}
                                </p>

                                <div className="flex flex-wrap gap-1.5">
                                    <Badge variant="outline">{tipo}</Badge>
                                    {estado && (
                                        <Badge variant="outline">
                                            {estado.nombre}
                                        </Badge>
                                    )}
                                    {evento.vencido && (
                                        <Badge
                                            variant="outline"
                                            className="border-destructive/40 text-destructive"
                                        >
                                            Vencido
                                        </Badge>
                                    )}
                                </div>
                            </li>
                        );
                    })}
                </ul>
            )}
        </section>
    );
}
