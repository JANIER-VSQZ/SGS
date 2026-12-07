import { Badge } from '@/components/ui/badge';
import type { TrabajoResumen } from '@/types/Solicitudes/iniciativa';
import { aprobaciones, ejecuciones } from './campos-iniciativa';

export function EstadosTrabajo({ trabajo }: { trabajo: TrabajoResumen }) {
    return (
        <span className="inline-flex flex-wrap gap-1.5">
            <EstadoAprobacion estado={trabajo.estado_aprobacion} />
            <Badge variant="outline" aria-label="Estado de ejecución">
                {ejecuciones.find(
                    (estado) => estado.id === trabajo.estado_ejecucion,
                )?.nombre ?? '—'}
            </Badge>
        </span>
    );
}

export function EstadoAprobacion({ estado }: { estado: string | null }) {
    return (
        <Badge
            variant="secondary"
            aria-label="Estado de aprobación"
            className={
                estado === 'requiere_cambios'
                    ? 'border-amber-200 bg-amber-100 text-amber-950 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100'
                    : undefined
            }
        >
            {aprobaciones.find((opcion) => opcion.id === estado)?.nombre ?? '—'}
        </Badge>
    );
}
