import {
    aprobaciones,
    ejecuciones,
} from '@/components/Solicitudes/opciones-trabajo';
import { Badge } from '@/components/ui/badge';
import type { TrabajoResumen } from '@/types/Solicitudes/iniciativa';

export function EstadosTrabajo({ trabajo }: { trabajo: TrabajoResumen }) {
    return (
        <span className="inline-flex flex-wrap gap-1.5">
            <EstadoAprobacion estado={trabajo.estado_aprobacion} />
            <EstadoEjecucion estado={trabajo.estado_ejecucion} />
        </span>
    );
}

export function EstadoEjecucion({ estado }: { estado: string | null }) {
    return (
        <Badge variant= {
                estado === 'cancelado' ? 'destructive' : 'outline'
            } aria-label="Estado de ejecución">
            {ejecuciones.find((opcion) => opcion.id === estado)?.nombre ?? '—'}
        </Badge>
    );
}

export function EstadoAprobacion({ estado }: { estado: string | null }) {
    return (
        <Badge
            variant= 'secondary'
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
