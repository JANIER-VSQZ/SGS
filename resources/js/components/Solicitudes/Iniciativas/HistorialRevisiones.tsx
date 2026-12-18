import type { ReactNode } from 'react';
import { ChevronDown } from 'lucide-react';
import { Checkbox } from '@/components/ui/checkbox';
import { fechaVisible } from '@/lib/formato';
import type { Catalogos } from '@/types/Solicitudes/iniciativa';
import type { Observacion, Revision } from '@/types/Solicitudes/revision';
import { EstadoAprobacion } from '../EstadosTrabajo';
import { etiquetaCampo, etiquetaObservacion } from './campos-revision';

const estados = {
    pendiente: 'Pendiente',
    atendida: 'Marcada como atendida',
    respondida: 'Respondida',
    resuelta: 'Confirmada por Comunicaciones',
};

function valorVisible(valor: unknown): ReactNode {
    if (valor == null || valor === '') {
        return '—';
    }
    if (typeof valor === 'boolean') {
        return valor ? 'Sí' : 'No';
    }
    if (Array.isArray(valor)) {
        return valor.length > 0 ? (
            <ul className="list-disc space-y-1 pl-4">
                {valor.map((item, indice) => (
                    <li key={indice}>{valorVisible(item)}</li>
                ))}
            </ul>
        ) : (
            '—'
        );
    }
    if (typeof valor === 'object') {
        return (
            <dl className="space-y-1">
                {Object.entries(valor)
                    .filter(
                        ([campo, dato]) =>
                            campo !== 'id' &&
                            campo !== 'codigo' &&
                            dato != null &&
                            dato !== '',
                    )
                    .map(([campo, dato]) => (
                        <div key={campo}>
                            <dt className="inline text-muted-foreground">
                                {campo.replaceAll('_', ' ')} ·{' '}
                            </dt>
                            <dd className="inline">{valorVisible(dato)}</dd>
                        </div>
                    ))}
            </dl>
        );
    }
    return typeof valor === 'string' || typeof valor === 'number' ? valor : '—';
}

function CambiosReenvio({
    reenvio,
    catalogos,
    trabajos,
}: {
    reenvio: NonNullable<Revision['reenvio']>;
    catalogos: Catalogos;
    trabajos: { id: number; titulo: string }[];
}) {
    const claves = Object.keys(reenvio.despues);
    return (
        <div className="grid gap-2 border-t pt-3">
            <h4 className="text-sm font-medium">
                Reenvío del {fechaVisible(reenvio.fecha)} · versión{' '}
                {reenvio.version}
            </h4>
            {claves.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Se reenviaron las respuestas. El contenido de la solicitud
                    se mantuvo.
                </p>
            ) : (
                <details className="text-sm">
                    <summary className="cursor-pointer font-medium">
                        Ver cambios del reenvío
                    </summary>
                    <dl className="mt-2 divide-y">
                        {claves.map((clave) => {
                            const anterior = reenvio.antes[clave];
                            const siguiente = reenvio.despues[clave];
                            const partes = clave.split('.');
                            const trabajo =
                                partes[0] === 'trabajo'
                                    ? trabajos.find(
                                          (fila) =>
                                              fila.id === Number(partes[1]),
                                      )
                                    : undefined;
                            const campo =
                                partes[0] === 'trabajo'
                                    ? partes.slice(2).join('.')
                                    : clave;
                            const esAdjunto = campo.startsWith('adjunto.');
                            const etiqueta = esAdjunto
                                ? anterior == null
                                    ? 'Adjunto incorporado'
                                    : siguiente == null
                                      ? 'Adjunto retirado'
                                      : 'Adjunto reemplazado'
                                : campo
                                  ? etiquetaCampo(catalogos, campo)
                                  : anterior == null
                                    ? 'Trabajo incorporado'
                                    : siguiente == null
                                      ? 'Trabajo retirado'
                                      : 'Trabajo actualizado';
                            return (
                                <div key={clave} className="grid gap-1 py-2">
                                    <dt className="font-medium">
                                        {trabajo && campo
                                            ? trabajo.titulo + ' · '
                                            : ''}
                                        {etiqueta}
                                    </dt>
                                    <dd className="grid gap-2 wrap-break-word sm:grid-cols-2">
                                        <div>
                                            <p className="text-xs text-muted-foreground">
                                                Anterior
                                            </p>
                                            {valorVisible(anterior)}
                                        </div>
                                        <div>
                                            <p className="text-xs text-muted-foreground">
                                                Nuevo
                                            </p>
                                            {valorVisible(siguiente)}
                                        </div>
                                    </dd>
                                </div>
                            );
                        })}
                    </dl>
                </details>
            )}
        </div>
    );
}

export function ObservacionRegistrada({
    observacion,
    catalogos,
    confirmar,
}: {
    observacion: Observacion;
    catalogos: Catalogos;
    confirmar?: ReactNode;
}) {
    return (
        <li className="grid gap-1 py-2 text-sm">
            <p className="font-medium wrap-break-word">
                {etiquetaObservacion(catalogos, observacion)}
            </p>
            <p className="wrap-break-word whitespace-pre-wrap">
                {observacion.descripcion}
            </p>
            <p className="text-xs text-muted-foreground">
                {estados[observacion.estado]}
                {observacion.ronda_resolucion &&
                    ' · Ronda ' + observacion.ronda_resolucion}
            </p>
            {observacion.respuesta && (
                <p className="wrap-break-word whitespace-pre-wrap">
                    <span className="font-medium">
                        Respuesta del solicitante
                    </span>{' '}
                    · {observacion.respuesta}
                </p>
            )}
            {confirmar}
        </li>
    );
}

export default function HistorialRevisiones({
    revisiones,
    catalogos,
    trabajos,
    confirmadas,
    alternar,
}: {
    revisiones: Revision[];
    catalogos: Catalogos;
    trabajos: { id: number; titulo: string }[];
    confirmadas?: number[];
    alternar?: (id: number, valor: boolean) => void;
}) {
    if (revisiones.length === 0) {
        return null;
    }
    return (
        <details
            className="group rounded-xl border bg-card"
            open={alternar ? true : undefined}
        >
            <summary className="flex cursor-pointer list-none items-center gap-2 rounded-xl px-4 py-3.5 hover:bg-muted/40 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring sm:px-5 [&::-webkit-details-marker]:hidden">
                <ChevronDown
                    aria-hidden="true"
                    className="size-4 shrink-0 -rotate-90 text-muted-foreground group-open:rotate-0"
                />
                <span className="font-semibold">
                    Historial de revisiones{' '}
                    <span className="text-sm font-normal text-muted-foreground">
                        ({revisiones.length})
                    </span>
                </span>
            </summary>
            <div className="grid gap-2 border-t p-4 sm:px-5">
                {revisiones.map((revision, indice) => (
                    <details
                        key={revision.id}
                        open={
                            indice === 0 ||
                            (alternar &&
                                revision.observaciones.some(
                                    (observacion) =>
                                        observacion.estado !== 'resuelta',
                                ))
                        }
                        className="rounded-md border px-2.5 py-1.5"
                    >
                        <summary className="cursor-pointer text-sm">
                            <span className="mr-2 font-medium">
                                Ronda {revision.ronda}
                            </span>
                            <EstadoAprobacion estado={revision.decision} />
                            <span className="ml-2 text-muted-foreground">
                                {revision.revisor} ·{' '}
                                {fechaVisible(revision.fecha)} · versión
                                revisada {revision.version}
                            </span>
                        </summary>
                        <div className="mt-2 grid gap-2">
                            {revision.motivo && (
                                <p className="text-sm wrap-break-word whitespace-pre-wrap">
                                    {revision.motivo}
                                </p>
                            )}
                            <ul className="divide-y">
                                {revision.observaciones.map((observacion) => (
                                    <ObservacionRegistrada
                                        key={observacion.id}
                                        observacion={observacion}
                                        catalogos={catalogos}
                                        confirmar={
                                            alternar &&
                                            revision.reenvio &&
                                            observacion.estado !==
                                                'resuelta' && (
                                                <label className="flex w-fit items-center gap-2 pt-1">
                                                    <Checkbox
                                                        checked={confirmadas?.includes(
                                                            observacion.id,
                                                        )}
                                                        onCheckedChange={(
                                                            valor,
                                                        ) =>
                                                            alternar(
                                                                observacion.id,
                                                                valor === true,
                                                            )
                                                        }
                                                    />
                                                    Confirmar que esta
                                                    observación está resuelta
                                                </label>
                                            )
                                        }
                                    />
                                ))}
                            </ul>
                            {revision.reenvio && (
                                <CambiosReenvio
                                    reenvio={revision.reenvio}
                                    catalogos={catalogos}
                                    trabajos={trabajos}
                                />
                            )}
                        </div>
                    </details>
                ))}
            </div>
        </details>
    );
}
