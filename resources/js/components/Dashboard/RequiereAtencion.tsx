import { Link } from '@inertiajs/react';
import {
    CalendarClock,
    ClipboardCheck,
    ClockAlert,
    FilePenLine,
    Megaphone,
    PackageCheck,
    Printer,
    Send,
    UserRoundPlus,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import BadgeEstado from '@/components/badge-estado';
import { fechaVisible } from '@/lib/formato';
import type { AtencionDashboard, MotivoAtencion } from '@/types/dashboard';

type PresentacionMotivo = {
    etiqueta: string;
    icono: LucideIcon;
    etiquetaFecha?: string;
    vencido?: boolean;
    estado?: 'requiere_cambios' | 'pendiente';
};

const presentacion: Record<MotivoAtencion, PresentacionMotivo> = {
    solicitud_requiere_cambios: {
        etiqueta: 'Requiere cambios',
        estado: 'requiere_cambios',
        icono: FilePenLine,
        etiquetaFecha: 'Enviada',
    },
    solicitud_reenviada: {
        etiqueta: 'Solicitud reenviada',
        icono: Send,
        etiquetaFecha: 'Reenviada',
    },
    solicitud_pendiente_revision: {
        etiqueta: 'Pendiente de revisión',
        estado: 'pendiente',
        icono: ClipboardCheck,
        etiquetaFecha: 'Enviada',
    },
    trabajo_sin_asignar: {
        etiqueta: 'Sin asignar',
        icono: UserRoundPlus,
        etiquetaFecha: 'Plazo',
    },
    trabajo_vencido: {
        etiqueta: 'Trabajo vencido',
        icono: ClockAlert,
        etiquetaFecha: 'Venció',
        vencido: true,
    },
    trabajo_proximo_a_vencer: {
        etiqueta: 'Próximo a vencer',
        icono: CalendarClock,
        etiquetaFecha: 'Vence',
    },
    publicacion_vencida: {
        etiqueta: 'Publicación vencida',
        icono: Megaphone,
        etiquetaFecha: 'Programada',
        vencido: true,
    },
    impresion_pendiente: {
        etiqueta: 'Impresión pendiente',
        estado: 'pendiente',
        icono: Printer,
    },
    entrega_pendiente: {
        etiqueta: 'Entrega pendiente',
        estado: 'pendiente',
        icono: PackageCheck,
    },
};

export default function RequiereAtencion({
    atencion,
    zonaHoraria,
}: {
    atencion: AtencionDashboard;
    zonaHoraria: string;
}) {
    const { elementos, enlaces } = atencion;
    const hayPendientes = elementos.length > 0;

    return (
        <section
            aria-labelledby="titulo-requiere-atencion"
            className="grid min-w-0 gap-3 rounded-xl border bg-card p-4 text-card-foreground"
        >
            <h2 id="titulo-requiere-atencion" className="text-lg font-semibold">
                Requiere atención
            </h2>

            {hayPendientes ? (
                <ul className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    {elementos.map((fila) => {
                        const { icono: Icono, etiquetaFecha } =
                            presentacion[fila.motivos[0]];

                        return (
                            <li
                                key={fila.id}
                                className="flex gap-3 rounded border-1 p-2 py-3"
                            >
                                <Icono
                                    aria-hidden="true"
                                    className="mt-0.5 size-4 shrink-0 text-muted-foreground"
                                />
                                <div className="grid min-w-0 gap-2">
                                    <h3 className="text-sm font-medium wrap-anywhere">
                                        <Link
                                            href={fila.url}
                                            className="rounded-sm hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                                        >
                                            {fila.titulo}
                                        </Link>
                                    </h3>

                                    <div className="flex flex-wrap gap-1.5">
                                        {fila.motivos.map((motivo) => (
                                            <BadgeEstado
                                                key={motivo}
                                                estado={
                                                    presentacion[motivo]
                                                        .estado ?? null
                                                }
                                                className={
                                                    presentacion[motivo].vencido
                                                        ? 'border-destructive/40 text-destructive'
                                                        : undefined
                                                }
                                            >
                                                {presentacion[motivo].etiqueta}
                                            </BadgeEstado>
                                        ))}
                                    </div>

                                    {fila.fecha !== null && (
                                        <p className="text-sm text-muted-foreground">
                                            {etiquetaFecha}{' '}
                                            <time dateTime={fila.fecha}>
                                                {fechaVisible(fila.fecha, {
                                                    dateStyle: 'medium',
                                                    timeStyle: 'short',
                                                    timeZone: zonaHoraria,
                                                })}
                                            </time>
                                        </p>
                                    )}
                                </div>
                            </li>
                        );
                    })}
                </ul>
            ) : (
                <p className="text-sm text-muted-foreground">
                    Estás al día con tus pendientes.
                </p>
            )}

            {hayPendientes && enlaces.length > 0 && (
                <footer className="flex flex-wrap gap-x-4 gap-y-2 border-t pt-3">
                    {enlaces.map(({ etiqueta, url }) => (
                        <Link
                            key={url}
                            href={url}
                            className="rounded-sm text-sm font-medium underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                        >
                            {etiqueta}
                        </Link>
                    ))}
                </footer>
            )}
        </section>
    );
}
