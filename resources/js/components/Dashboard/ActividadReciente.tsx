import { Link } from '@inertiajs/react';
import {
    CalendarClock,
    CircleCheck,
    CircleX,
    FilePenLine,
    FilePlus2,
    History,
    Megaphone,
    PackageCheck,
    Printer,
    Send,
    UserCheck,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { fechaVisible } from '@/lib/formato';
import type { EventoActividad } from '@/types/dashboard';

const iconos: Partial<Record<string, LucideIcon>> = {
    iniciativa_registrada: FilePlus2,
    cambios_solicitados: FilePenLine,
    solicitud_reenviada: Send,
    trabajo_aceptado: CircleCheck,
    trabajo_rechazado: CircleX,
    trabajo_asignado: UserCheck,
    trabajo_reasignado: UserCheck,
    trabajo_programacion_actualizada: CalendarClock,
    trabajo_finalizado: CircleCheck,
    entregable_registrado: PackageCheck,
    impresion_registrada: Printer,
    entrega_registrada: PackageCheck,
    publicacion_confirmada: Megaphone,
};

export default function ActividadReciente({
    eventos,
    zonaHoraria,
}: {
    eventos: EventoActividad[];
    zonaHoraria: string;
}) {
    return (
        <section
            aria-labelledby="titulo-actividad-reciente"
            className="grid min-w-0 gap-3 rounded-xl border bg-card p-4 text-card-foreground"
        >
            <h2
                id="titulo-actividad-reciente"
                className="text-lg font-semibold"
            >
                Actividad reciente
            </h2>

            {eventos.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Todavía no hay actividad para mostrar.
                </p>
            ) : (
                <ol className="divide-y">
                    {eventos.map((evento) => {
                        const Icono = iconos[evento.accion] ?? History;

                        return (
                            <li key={evento.id} className="flex gap-2.5 py-3">
                                <Icono
                                    aria-hidden="true"
                                    className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                />

                                <div className="grid min-w-0 gap-1">
                                    <p className="text-sm font-medium wrap-anywhere">
                                        {evento.url === null ? (
                                            evento.descripcion
                                        ) : (
                                            <Link
                                                href={evento.url}
                                                className="rounded-sm hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                                            >
                                                {evento.descripcion}
                                            </Link>
                                        )}
                                    </p>

                                    <p className="text-xs wrap-anywhere text-muted-foreground">
                                        <time dateTime={evento.fecha}>
                                            {fechaVisible(evento.fecha, {
                                                dateStyle: 'medium',
                                                timeStyle: 'short',
                                                timeZone: zonaHoraria,
                                            })}
                                        </time>
                                        {evento.persona &&
                                            ` · ${evento.persona}`}
                                    </p>
                                </div>
                            </li>
                        );
                    })}
                </ol>
            )}
        </section>
    );
}
