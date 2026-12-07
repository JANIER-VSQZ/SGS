import { ChevronRight } from 'lucide-react';
import type { EventoIniciativa } from '@/types/Solicitudes/iniciativa';
import { fechaVisible } from './campos-iniciativa';

export default function EventosIniciativa({
    titulo,
    eventos,
}: {
    titulo: string;
    eventos: EventoIniciativa[];
}) {
    if (eventos.length === 0) {
        return null;
    }

    return (
        <details className="group rounded-lg border bg-card">
            <summary className="flex min-h-10 cursor-pointer list-none items-center gap-2 rounded-sm px-3 text-sm font-medium hover:bg-muted/50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring sm:px-4 [&::-webkit-details-marker]:hidden">
                <ChevronRight
                    aria-hidden="true"
                    className="size-4 shrink-0 text-muted-foreground group-open:rotate-90"
                />
                <span>{titulo}</span>
                <span className="text-xs font-normal text-muted-foreground">
                    ({eventos.length})
                </span>
            </summary>
            <ul className="divide-y border-t px-3 sm:px-4">
                {eventos.map((evento) => (
                    <li key={evento.id} className="grid gap-1 py-2 text-sm">
                        <p className="wrap-break-word whitespace-pre-wrap">
                            {evento.descripcion}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {evento.persona} · {fechaVisible(evento.fecha)}
                        </p>
                    </li>
                ))}
            </ul>
        </details>
    );
}
