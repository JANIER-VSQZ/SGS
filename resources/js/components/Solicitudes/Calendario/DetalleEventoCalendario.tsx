import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import BadgeEstado from '@/components/badge-estado';
import AlertaPlazo from '@/components/Solicitudes/Trabajos/AlertaPlazo';
import { anclaEntregable } from '@/components/Solicitudes/Trabajos/Entregables/anclas';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { fechaVisible } from '@/lib/formato';
import type { EventoCalendario } from '@/types/Solicitudes/calendario';
import {
    estadosCalendario,
    tiposCalendario,
    zonaCalendario,
} from './opciones-calendario';

function enlaceOrigen(evento: EventoCalendario) {
    const { tipo, url_origen: url, origen_id: id } = evento;

    if (!url || url.includes('#')) {
        return url;
    }

    if (tipo === 'publicacion') {
        return `${url}#${anclaEntregable('publicacion', id)}`;
    }

    if (tipo === 'impresion' || tipo === 'entrega') {
        return `${url}#${anclaEntregable('entregable', id)}`;
    }

    return url;
}

export default function DetalleEventoCalendario({
    evento,
    cerrar,
    devolverFoco,
}: {
    evento: EventoCalendario | null;
    cerrar: () => void;
    devolverFoco: (evento: Event) => void;
}) {
    const formatoFecha: Intl.DateTimeFormatOptions = evento?.dia_completo
        ? { dateStyle: 'medium', timeZone: 'UTC' }
        : {
              dateStyle: 'medium',
              timeStyle: 'short',
              timeZone: zonaCalendario,
          };
    const enlace = evento && enlaceOrigen(evento);
    const estado = estadosCalendario.find(({ id }) => id === evento?.estado);
    const etiquetaPlazo =
        evento?.tipo === 'trabajo' ? (evento.descripcion ?? 'Plazo') : null;
    const campos = evento
        ? [
              {
                  etiqueta: etiquetaPlazo ?? (evento.fin ? 'Inicio' : 'Fecha'),
                  valor: fechaVisible(evento.inicio, formatoFecha),
              },
              {
                  etiqueta: 'Fin',
                  valor: evento.fin && fechaVisible(evento.fin, formatoFecha),
              },
              { etiqueta: 'Proyecto', valor: evento.proyecto?.nombre },
              {
                  etiqueta: 'Responsables',
                  valor: evento.responsables
                      .map(({ nombre }) => nombre)
                      .join(', '),
              },
          ]
        : [];

    return (
        <Dialog
            open={evento !== null}
            onOpenChange={(abierto) => {
                if (!abierto) {
                    cerrar();
                }
            }}
        >
            {evento && (
                <DialogContent
                    onCloseAutoFocus={devolverFoco}
                    className="max-h-[calc(100dvh-2rem)] overflow-y-auto"
                >
                    <DialogHeader>
                        <DialogTitle className="pr-6 wrap-anywhere">
                            {evento.titulo}
                        </DialogTitle>
                        <DialogDescription>
                            {tiposCalendario[evento.tipo].nombre}
                            {evento.dia_completo && ' · Todo el día'}
                        </DialogDescription>
                    </DialogHeader>
                    {(estado || evento.vencido) && (
                        <div className="flex flex-wrap gap-2">
                            {estado && (
                                <BadgeEstado estado={estado.id}>
                                    {estado.nombre}
                                </BadgeEstado>
                            )}
                            <AlertaPlazo
                                vencido={evento.vencido}
                                proximo_a_vencer={false}
                            />
                        </div>
                    )}
                    <dl className="grid grid-cols-2 gap-4 text-sm">
                        {campos.map(({ etiqueta, valor }) =>
                            valor ? (
                                <div key={etiqueta} className="min-w-0">
                                    <dt className="text-muted-foreground">
                                        {etiqueta}
                                    </dt>
                                    <dd className="mt-1 font-medium wrap-anywhere">
                                        {valor}
                                    </dd>
                                </div>
                            ) : null,
                        )}
                    </dl>
                    {evento.descripcion && etiquetaPlazo === null && (
                        <p className="text-sm wrap-anywhere whitespace-pre-wrap text-muted-foreground">
                            {evento.descripcion}
                        </p>
                    )}
                    {enlace && (
                        <DialogFooter>
                            <Button asChild variant="outline">
                                <Link href={enlace}>
                                    Abrir registro de origen{' '}
                                    <ArrowUpRight aria-hidden="true" />
                                </Link>
                            </Button>
                        </DialogFooter>
                    )}
                </DialogContent>
            )}
        </Dialog>
    );
}
