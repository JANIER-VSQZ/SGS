import { FileText, Link2, Paperclip } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { tamanoArchivo } from '@/lib/formato';
import { cn } from '@/lib/utils';
import type { Adjuntos } from '@/types/Solicitudes/iniciativa';
import BotonObservar from './BotonObservar';
import type { DestinoRevision } from './campos-revision';
import { EnlaceAdjunto } from './EnlaceAdjunto';

type AdjuntosLecturaProps = {
    adjuntos: Adjuntos;
    iniciativa?: number;
    descargaTrabajo?: string;
    observar?: (destino: DestinoRevision) => void;
    trabajo?: { id: number; titulo: string };
    compacto: boolean;
};

export default function SeccionAdjuntosLectura(
    props: AdjuntosLecturaProps & { lecturaTrabajo?: boolean; panel?: boolean },
) {
    const {
        adjuntos,
        compacto,
        observar,
        trabajo,
        lecturaTrabajo = false,
        panel,
    } = props;
    const Encabezado = panel ? 'h2' : lecturaTrabajo ? 'h5' : 'h4';
    const panelVacio =
        panel &&
        adjuntos.nuevos.length === 0 &&
        adjuntos.existentes.every((adjunto) =>
            adjuntos.eliminados.includes(adjunto.id),
        );

    return (
        <div
            className={cn(
                panel
                    ? 'grid gap-2 rounded-xl border bg-card px-4 py-3.5 sm:px-5'
                    : cn(
                          'grid border-t',
                          compacto ? 'gap-1 pt-2' : 'gap-2 pt-3',
                      ),
            )}
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <Encabezado
                    className={panel ? 'font-semibold' : 'text-sm font-medium'}
                >
                    {lecturaTrabajo
                        ? 'Adjuntos del trabajo'
                        : 'Adjuntos generales'}
                </Encabezado>
                {panelVacio && (
                    <p className="text-sm text-muted-foreground">
                        Sin adjuntos
                    </p>
                )}
                {observar && (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() =>
                            observar(
                                trabajo
                                    ? {
                                          tipo: 'archivo_faltante',
                                          trabajo_id: trabajo.id,
                                          etiqueta:
                                              trabajo.titulo +
                                              ' · Adjunto faltante',
                                      }
                                    : {
                                          tipo: 'archivo_faltante',
                                          etiqueta: 'Adjunto general faltante',
                                      },
                            )
                        }
                    >
                        <Paperclip /> Señalar adjunto faltante
                    </Button>
                )}
            </div>
            {!panelVacio && <AdjuntosLectura {...props} />}
        </div>
    );
}

function AdjuntosLectura({
    adjuntos,
    iniciativa,
    descargaTrabajo,
    observar,
    trabajo,
    compacto,
}: AdjuntosLecturaProps) {
    const existentes = adjuntos.existentes.filter(
        (adjunto) => !adjuntos.eliminados.includes(adjunto.id),
    );
    if (existentes.length === 0 && adjuntos.nuevos.length === 0) {
        return <p className="text-sm text-muted-foreground">Sin adjuntos.</p>;
    }

    return (
        <ul className="divide-y text-sm">
            {existentes.map((adjunto) => (
                <li
                    key={adjunto.id}
                    className={cn(
                        'flex items-start gap-2',
                        compacto ? 'py-1' : 'py-2',
                    )}
                >
                    {adjunto.url_externa ? (
                        <Link2 className="size-4 shrink-0" />
                    ) : (
                        <FileText className="size-4 shrink-0" />
                    )}
                    <div className="min-w-0 flex-1">
                        {iniciativa || descargaTrabajo ? (
                            <EnlaceAdjunto
                                adjunto={adjunto}
                                iniciativa={iniciativa}
                                descargaTrabajo={descargaTrabajo}
                            />
                        ) : (
                            adjunto.nombre
                        )}
                        <p className="text-xs wrap-anywhere text-muted-foreground">
                            {adjunto.uso}
                            {adjunto.tamano_bytes != null &&
                                ' · ' + tamanoArchivo(adjunto.tamano_bytes)}
                            {adjunto.tipo && ' · ' + adjunto.tipo}
                        </p>
                    </div>
                    {observar && !adjunto.es_interno && (
                        <BotonObservar
                            etiqueta={adjunto.nombre ?? 'adjunto'}
                            agregar={() =>
                                observar({
                                    tipo: 'archivo',
                                    trabajo_id: trabajo?.id,
                                    adjunto_id: adjunto.id,
                                    etiqueta: [
                                        trabajo?.titulo,
                                        adjunto.nombre ?? 'Adjunto',
                                    ]
                                        .filter(Boolean)
                                        .join(' · '),
                                })
                            }
                        />
                    )}
                </li>
            ))}
            {adjuntos.nuevos.map((adjunto) => (
                <li
                    key={adjunto.clave}
                    className={cn(
                        'flex items-start gap-2',
                        compacto ? 'py-1' : 'py-2',
                    )}
                >
                    {adjunto.archivo ? (
                        <FileText className="size-4 shrink-0" />
                    ) : (
                        <Link2 className="size-4 shrink-0" />
                    )}
                    <div className="min-w-0">
                        <p className="font-medium wrap-break-word">
                            {adjunto.archivo?.name ?? adjunto.url_externa}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {adjunto.archivo
                                ? tamanoArchivo(adjunto.archivo.size)
                                : 'Enlace externo'}
                        </p>
                    </div>
                </li>
            ))}
        </ul>
    );
}
