import {
    aprobaciones,
    ejecuciones,
} from '@/components/Solicitudes/opciones-trabajo';
import BadgeEstado from '@/components/badge-estado';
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
        <BadgeEstado estado={estado} aria-label="Estado de ejecución">
            {ejecuciones.find((opcion) => opcion.id === estado)?.nombre ?? '—'}
        </BadgeEstado>
    );
}

export function EstadoAprobacion({ estado }: { estado: string | null }) {
    return (
        <BadgeEstado
            estado={estado}
            variant="secondary"
            aria-label="Estado de aprobación"
        >
            {aprobaciones.find((opcion) => opcion.id === estado)?.nombre ?? '—'}
        </BadgeEstado>
    );
}
