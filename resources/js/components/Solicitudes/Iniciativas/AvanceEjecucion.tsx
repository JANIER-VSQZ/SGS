import { Badge } from '@/components/ui/badge';
import type { ResumenEjecucion } from '@/types/Solicitudes/iniciativa';
import { EstadoEjecucion } from '../EstadosTrabajo';

export default function AvanceEjecucion({
    resumen,
    desglose = false,
}: {
    resumen: ResumenEjecucion;
    desglose?: boolean;
}) {
    const { estado, porcentaje, operativos, terminados, cancelados, vencidos } =
        resumen;
    const estadosAbiertos = [
        { etiqueta: 'Sin iniciar', cantidad: resumen.sin_iniciar },
        { etiqueta: 'En curso', cantidad: resumen.en_curso },
        { etiqueta: 'En pausa', cantidad: resumen.en_pausa },
    ].filter(({ cantidad }) => cantidad > 0);

    return (
        <div className="grid gap-2">
            <div className="flex flex-wrap gap-1.5">
                {estado === 'sin_trabajos' ? (
                    <Badge variant="secondary">Sin trabajos</Badge>
                ) : estado === 'sin_trabajos_operativos' ? (
                    <Badge variant="secondary">
                        Sin trabajos para ejecutar
                    </Badge>
                ) : (
                    <EstadoEjecucion estado={estado} />
                )}
                {vencidos > 0 && (
                    <Badge variant="destructive">
                        {vencidos} {vencidos === 1 ? 'vencido' : 'vencidos'}
                    </Badge>
                )}
                {cancelados > 0 && (
                    <Badge variant="secondary">
                        {cancelados}{' '}
                        {cancelados === 1 ? 'cancelado' : 'cancelados'}
                    </Badge>
                )}
            </div>
            {porcentaje !== null && (
                <div className="grid gap-1">
                    <div className="flex flex-wrap items-baseline justify-between gap-x-2 text-xs">
                        <span className="text-muted-foreground">
                            {terminados} de {operativos} terminados
                        </span>
                        <span className="font-medium tabular-nums">
                            {porcentaje}%
                        </span>
                    </div>
                    <progress
                        aria-label="Avance de ejecución"
                        className="h-1.5 w-full overflow-hidden rounded-full accent-primary"
                        max={100}
                        value={porcentaje}
                    />
                </div>
            )}
            {desglose && estadosAbiertos.length > 0 && (
                <dl className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                    {estadosAbiertos.map(({ etiqueta, cantidad }) => (
                        <div
                            className="flex items-baseline gap-1"
                            key={etiqueta}
                        >
                            <dt>{etiqueta}</dt>
                            <dd className="font-medium text-foreground tabular-nums">
                                {cantidad}
                            </dd>
                        </div>
                    ))}
                </dl>
            )}
        </div>
    );
}
