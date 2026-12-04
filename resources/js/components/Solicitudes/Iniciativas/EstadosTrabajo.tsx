import { Badge } from '@/components/ui/badge';
import type { TrabajoResumen } from '@/types/Solicitudes/iniciativa';
import { aprobaciones, ejecuciones } from './campos-iniciativa';

export function EstadosTrabajo({ trabajo }: { trabajo: TrabajoResumen }) {
    return (
        <div className="flex flex-wrap gap-1.5">
            <Badge variant="secondary" aria-label="Estado de aprobación">
                {aprobaciones.find(
                    (estado) => estado.id === trabajo.estado_aprobacion,
                )?.nombre ?? '—'}
            </Badge>
            <Badge variant="outline" aria-label="Estado de ejecución">
                {ejecuciones.find(
                    (estado) => estado.id === trabajo.estado_ejecucion,
                )?.nombre ?? '—'}
            </Badge>
        </div>
    );
}
