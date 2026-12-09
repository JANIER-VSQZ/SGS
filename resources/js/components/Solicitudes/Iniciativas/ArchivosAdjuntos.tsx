import { Link2, Upload } from 'lucide-react';
import { useContext, useId, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { claseControl } from '@/components/Solicitudes/CampoEditable';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { tamanoArchivo } from '@/lib/formato';
import { cn } from '@/lib/utils';
import type {
    AdjuntoNuevo,
    LimitesAdjuntos,
} from '@/types/Solicitudes/adjunto';
import type { Errores } from '@/types/Solicitudes/campo';
import type {
    Adjuntos,
    AdjuntoExistente,
    RequisitoAdjunto,
} from '@/types/Solicitudes/iniciativa';
import FilaAdjuntoNuevo from '../FilaAdjuntoNuevo';
import AvisoObservaciones from './AvisoObservaciones';
import { EnlaceAdjunto } from './EnlaceAdjunto';
import {
    ContextoCorreccion,
    useObservacionesAdjunto,
} from './observaciones-contexto';

type Props = {
    titulo: string;
    uso: RequisitoAdjunto[];
    adjuntos: Adjuntos;
    actualizar: (adjuntos: Adjuntos) => void;
    clave: () => string;
    limites: LimitesAdjuntos;
    campo: string;
    errores: Errores;
    iniciativa?: number;
    trabajoId?: number;
};

function AvisoAdjunto({
    trabajo,
    adjunto,
}: {
    trabajo?: number;
    adjunto?: number;
}) {
    const observaciones = useObservacionesAdjunto(trabajo, adjunto);
    return <AvisoObservaciones observaciones={observaciones} />;
}

export default function ArchivosAdjuntos({
    titulo,
    uso,
    adjuntos,
    actualizar,
    clave,
    limites,
    campo,
    errores,
    iniciativa,
    trabajoId,
}: Props) {
    const [seleccion, setSeleccion] = useState(0);
    const [arrastrando, setArrastrando] = useState(false);
    const [reemplazando, setReemplazando] = useState<AdjuntoExistente | null>(
        null,
    );
    const esCorreccion = useContext(ContextoCorreccion) !== null;
    const controles = useRef<HTMLDivElement>(null);
    const input = useRef<HTMLInputElement>(null);
    const id = useId();
    const opciones = [
        ...new Map(uso.map((regla) => [regla.id, regla])).values(),
    ];
    const regla =
        opciones.find((opcion) => opcion.id === seleccion) ?? opciones[0];
    const permiteEnlace =
        regla &&
        uso
            .filter((opcion) => opcion.id === regla.id)
            .every((opcion) => opcion.permite_enlace_externo);
    function quitarNuevo(fila: AdjuntoNuevo) {
        actualizar({
            ...adjuntos,
            nuevos: adjuntos.nuevos.filter(
                (actual) => actual.clave !== fila.clave,
            ),
            eliminados: adjuntos.eliminados.filter(
                (id) => id !== fila.reemplaza_id,
            ),
        });
    }

    function agregar(archivos: (File | null)[]) {
        if (!regla || archivos.length === 0) {
            return;
        }
        actualizar({
            ...adjuntos,
            eliminados: reemplazando
                ? [...adjuntos.eliminados, reemplazando.id]
                : adjuntos.eliminados,
            nuevos: [
                ...adjuntos.nuevos,
                ...(reemplazando ? archivos.slice(0, 1) : archivos).map(
                    (archivo) => ({
                        clave: clave(),
                        archivo,
                        uso_archivo_id: regla.id,
                        url_externa: '',
                        reemplaza_id: reemplazando?.id,
                    }),
                ),
            ],
        });
        setReemplazando(null);
    }

    return (
        <section
            className="grid gap-3 rounded-lg border p-4"
            aria-labelledby={id + '-titulo'}
        >
            <h3 id={id + '-titulo'} className="font-medium">
                {titulo}
            </h3>
            <AvisoAdjunto trabajo={trabajoId} />
            {regla && (
                <>
                    <div ref={controles} className="grid gap-2 sm:max-w-sm">
                        <Label htmlFor={id}>Uso del adjunto</Label>
                        <select
                            id={id}
                            value={regla.id}
                            className={claseControl}
                            onChange={(evento) =>
                                setSeleccion(Number(evento.target.value))
                            }
                        >
                            {opciones.map((opcion) => (
                                <option key={opcion.id} value={opcion.id}>
                                    {opcion.nombre}
                                </option>
                            ))}
                        </select>
                    </div>
                    {reemplazando && (
                        <div
                            role="status"
                            className="flex flex-wrap items-center gap-2 text-sm"
                        >
                            <span>
                                Selecciona el reemplazo para{' '}
                                {reemplazando.nombre}.
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => setReemplazando(null)}
                            >
                                Cancelar reemplazo
                            </Button>
                        </div>
                    )}
                    <div
                        className={cn(
                            'flex flex-wrap items-center gap-3 rounded-lg border border-dashed p-4',
                            arrastrando && 'border-primary bg-accent',
                        )}
                        onDragOver={(evento) => {
                            evento.preventDefault();
                            setArrastrando(true);
                        }}
                        onDragLeave={() => setArrastrando(false)}
                        onDrop={(evento) => {
                            evento.preventDefault();
                            setArrastrando(false);
                            agregar(Array.from(evento.dataTransfer.files));
                        }}
                    >
                        <input
                            ref={input}
                            type="file"
                            multiple={!reemplazando}
                            hidden
                            accept={limites.extensiones
                                .map((extension) => '.' + extension)
                                .join(',')}
                            onChange={(evento) => {
                                agregar(Array.from(evento.target.files ?? []));
                                evento.target.value = '';
                            }}
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => input.current?.click()}
                        >
                            <Upload /> Seleccionar archivos
                        </Button>
                        {permiteEnlace && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => agregar([null])}
                            >
                                <Link2 /> Agregar enlace
                            </Button>
                        )}
                        <p className="basis-full text-xs text-muted-foreground">
                            También puedes arrastrar archivos a esta área. Hasta{' '}
                            {tamanoArchivo(limites.max_archivo_kb * 1024)} por
                            archivo y{' '}
                            {tamanoArchivo(limites.max_total_kb * 1024)} en
                            total.
                        </p>
                    </div>
                </>
            )}
            {!regla &&
                adjuntos.existentes.length === 0 &&
                adjuntos.nuevos.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        Los servicios seleccionados no tienen usos de adjuntos
                        configurados para esta sección.
                    </p>
                )}
            <InputError message={errores[campo]} />
            <InputError message={errores[campo + '_eliminados']} />
            {(adjuntos.existentes.length > 0 || adjuntos.nuevos.length > 0) && (
                <ul className="divide-y">
                    {adjuntos.existentes.map((adjunto) => {
                        const eliminado = adjuntos.eliminados.includes(
                            adjunto.id,
                        );
                        return (
                            <li
                                key={adjunto.id}
                                className="flex flex-wrap items-center justify-between gap-2 py-2 text-sm"
                            >
                                <div className="min-w-0 flex-1">
                                    {iniciativa && (
                                        <EnlaceAdjunto
                                            adjunto={adjunto}
                                            iniciativa={iniciativa}
                                        />
                                    )}
                                    <p className="text-xs text-muted-foreground">
                                        {eliminado
                                            ? adjuntos.nuevos.some(
                                                  (fila) =>
                                                      fila.reemplaza_id ===
                                                      adjunto.id,
                                              )
                                                ? 'Se reemplazará al reenviar'
                                                : 'Se retirará al guardar'
                                            : adjunto.uso}
                                    </p>
                                    <AvisoAdjunto
                                        trabajo={trabajoId}
                                        adjunto={adjunto.id}
                                    />
                                </div>
                                {esCorreccion &&
                                    !eliminado &&
                                    !adjunto.es_interno &&
                                    regla && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => {
                                                setReemplazando(adjunto);
                                                setSeleccion(
                                                    adjunto.uso_archivo_id,
                                                );
                                                controles.current
                                                    ?.querySelector('select')
                                                    ?.focus();
                                            }}
                                        >
                                            Reemplazar
                                        </Button>
                                    )}
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    disabled={
                                        esCorreccion && adjunto.es_interno
                                    }
                                    onClick={() =>
                                        actualizar({
                                            ...adjuntos,
                                            nuevos: eliminado
                                                ? adjuntos.nuevos.filter(
                                                      (fila) =>
                                                          fila.reemplaza_id !==
                                                          adjunto.id,
                                                  )
                                                : adjuntos.nuevos,
                                            eliminados: eliminado
                                                ? adjuntos.eliminados.filter(
                                                      (id) => id !== adjunto.id,
                                                  )
                                                : [
                                                      ...adjuntos.eliminados,
                                                      adjunto.id,
                                                  ],
                                        })
                                    }
                                >
                                    {eliminado ? 'Conservar' : 'Retirar'}
                                </Button>
                            </li>
                        );
                    })}
                    {adjuntos.nuevos.map((fila, indice) => (
                        <FilaAdjuntoNuevo
                            key={fila.clave}
                            fila={fila}
                            id={id + fila.clave}
                            ubicacion={campo + '.' + indice}
                            nombreUso={
                                opciones.find(
                                    (opcion) =>
                                        opcion.id === fila.uso_archivo_id,
                                )?.nombre ?? 'Uso no disponible'
                            }
                            errores={errores}
                            cambiarEnlace={(url_externa) =>
                                actualizar({
                                    ...adjuntos,
                                    nuevos: adjuntos.nuevos.map((adjunto) =>
                                        adjunto.clave === fila.clave
                                            ? { ...fila, url_externa }
                                            : adjunto,
                                    ),
                                })
                            }
                            quitar={() => quitarNuevo(fila)}
                        />
                    ))}
                </ul>
            )}
        </section>
    );
}
