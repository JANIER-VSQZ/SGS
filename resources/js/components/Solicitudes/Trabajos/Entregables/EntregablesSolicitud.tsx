import { useId } from 'react';
import { fechaVisible } from '@/components/Solicitudes/Iniciativas/campos-iniciativa';
import { descargar } from '@/routes/solicitudes/entregables';
import type { EntregablesPorTrabajo } from '@/types/Solicitudes/entregable';
import AdjuntosEntregable from './AdjuntosEntregable';

export default function EntregablesSolicitud({
    iniciativa,
    trabajos,
}: {
    iniciativa: string;
    trabajos: EntregablesPorTrabajo[];
}) {
    const id = useId();

    if (trabajos.length === 0) return null;

    return (
        <section
            aria-labelledby={id}
            className="min-w-0 rounded-lg border bg-card"
        >
            <h2 id={id} className="p-4 font-semibold">
                Entregables recibidos
            </h2>
            <div className="divide-y border-t">
                {trabajos.map(
                    ({ trabajo_codigo, trabajo_titulo, entregables }) => (
                        <div key={trabajo_codigo} className="grid gap-3 p-4">
                            <h3 className="text-sm font-medium wrap-anywhere">
                                {trabajo_titulo}
                            </h3>
                            <ul className="grid gap-3 sm:grid-cols-2">
                                {entregables.map((entregable) => (
                                    <li
                                        key={entregable.id}
                                        className="grid min-w-0 content-start gap-2 rounded-md border p-3"
                                    >
                                        <h4 className="text-sm font-semibold wrap-anywhere">
                                            {entregable.nombre}
                                        </h4>
                                        {entregable.fecha_entrega && (
                                            <p className="text-xs text-muted-foreground">
                                                Entregado el{' '}
                                                {fechaVisible(
                                                    entregable.fecha_entrega,
                                                )}
                                            </p>
                                        )}
                                        {entregable.descripcion && (
                                            <p className="text-sm wrap-anywhere whitespace-pre-wrap">
                                                {entregable.descripcion}
                                            </p>
                                        )}
                                        <AdjuntosEntregable
                                            archivos={entregable.archivos}
                                            descargar={(adjunto) =>
                                                descargar.url([
                                                    iniciativa,
                                                    trabajo_codigo,
                                                    entregable.id,
                                                    adjunto,
                                                ])
                                            }
                                        />
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ),
                )}
            </div>
        </section>
    );
}
