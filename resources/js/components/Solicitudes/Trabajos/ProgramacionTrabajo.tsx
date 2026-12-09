import { CalendarClock } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import type { TrabajoGestion } from '@/types/Solicitudes/trabajo';

export default function ProgramacionTrabajo({
    trabajo,
    verInterno,
    editar,
}: {
    trabajo: TrabajoGestion;
    verInterno: boolean;
    editar?: (boton: HTMLButtonElement) => void;
}) {
    const fechas = [
        { etiqueta: 'Inicio previsto', fecha: trabajo.fecha_inicio_programada },
        { etiqueta: 'Entrega acordada', fecha: trabajo.fecha_entrega_acordada },
        { etiqueta: 'Inicio real', fecha: trabajo.fecha_inicio_real },
        { etiqueta: 'Finalización real', fecha: trabajo.fecha_finalizacion },
        ...(trabajo.fecha_cancelacion
            ? [{ etiqueta: 'Cancelación', fecha: trabajo.fecha_cancelacion }]
            : []),
    ];

    return (
        <section
            className="grid gap-4 rounded-xl border bg-card p-4 sm:p-5"
            aria-labelledby="programacion-trabajo"
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 id="programacion-trabajo" className="font-semibold">
                    Programación
                </h2>
                {editar && (
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={(evento) => editar(evento.currentTarget)}
                    >
                        <CalendarClock aria-hidden="true" /> Editar programación
                    </Button>
                )}
            </div>
            <dl className="grid gap-4 text-sm sm:grid-cols-2">
                <div className="grid gap-1">
                    <dt className="text-muted-foreground">
                        Prioridad operativa
                    </dt>
                    <dd className="font-medium">
                        {trabajo.prioridad_operativa ?? '—'}
                    </dd>
                </div>
                {fechas.map(({ etiqueta, fecha }) => (
                    <div className="grid gap-1" key={etiqueta}>
                        <dt className="text-muted-foreground">{etiqueta}</dt>
                        <dd className="font-medium">{fechaVisible(fecha)}</dd>
                    </div>
                ))}
            </dl>
            {verInterno && trabajo.indicaciones_internas && (
                <div className="grid gap-1 border-t pt-3 text-sm">
                    <h3 className="font-medium">Indicaciones internas</h3>
                    <p className="wrap-anywhere whitespace-pre-wrap text-muted-foreground">
                        {trabajo.indicaciones_internas}
                    </p>
                </div>
            )}
        </section>
    );
}
