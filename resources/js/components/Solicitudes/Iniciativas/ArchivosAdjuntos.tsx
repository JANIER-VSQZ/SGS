import { FileText, Link2, Upload, X } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { descargar } from '@/routes/iniciativas';
import type {
    Adjuntos,
    AdjuntoExistente,
    AdjuntoNuevo,
    Errores,
    LimitesAdjuntos,
    RequisitoAdjunto,
} from '@/types/Solicitudes/iniciativa';
import { claseControl } from './Campos';
import AvisoObservaciones from './AvisoObservaciones';
import {
    ContextoCorreccion,
    useObservacionesAdjunto,
} from './observaciones-contexto';
import { useContext } from 'react';

export function tamano(bytes: number): string {
    const formato = new Intl.NumberFormat('es-HN', {
        maximumFractionDigits: 1,
    });
    return bytes >= 1024 * 1024
        ? formato.format(bytes / (1024 * 1024)) + ' MB'
        : formato.format(bytes / 1024) + ' KB';
}

export function EnlaceAdjunto({
    adjunto,
    iniciativa,
}: {
    adjunto: AdjuntoExistente;
    iniciativa: number;
}) {
    if (adjunto.url_externa) {
        return (
            <a
                href={adjunto.url_externa}
                target="_blank"
                rel="noreferrer"
                className="font-medium wrap-break-word underline underline-offset-2"
            >
                {adjunto.nombre}
            </a>
        );
    }
    if (adjunto.descargable) {
        return (
            <a
                href={descargar.url([iniciativa, adjunto.archivo_id])}
                className="font-medium wrap-break-word underline underline-offset-2"
            >
                {adjunto.nombre}
            </a>
        );
    }

    return (
        <span className="font-medium wrap-break-word">{adjunto.nombre}</span>
    );
}

function VistaPrevia({ archivo }: { archivo: File }) {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(archivo.type)) {
        return (
            <FileText
                className="size-5 shrink-0 text-muted-foreground"
                aria-hidden="true"
            />
        );
    }

    return (
        <img
            alt=""
            className="size-12 shrink-0 rounded object-cover"
            ref={(elemento) => {
                if (!elemento) {
                    return;
                }
                const url = URL.createObjectURL(archivo);
                elemento.src = url;
                return () => URL.revokeObjectURL(url);
            }}
        />
    );
}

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
                            {tamano(limites.max_archivo_kb * 1024)} por archivo
                            y {tamano(limites.max_total_kb * 1024)} en total.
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
                    {adjuntos.nuevos.map((fila, indice) => {
                        const ubicacion = campo + '.' + indice;
                        const nombreUso =
                            opciones.find(
                                (opcion) => opcion.id === fila.uso_archivo_id,
                            )?.nombre ?? 'Uso no disponible';
                        return (
                            <li
                                key={fila.clave}
                                className="flex flex-wrap items-center gap-3 py-2"
                            >
                                {fila.archivo ? (
                                    <VistaPrevia archivo={fila.archivo} />
                                ) : (
                                    <Link2
                                        className="size-5 shrink-0 text-muted-foreground"
                                        aria-hidden="true"
                                    />
                                )}
                                <div className="grid min-w-40 flex-1 gap-1">
                                    {fila.archivo ? (
                                        <>
                                            <p className="text-sm font-medium wrap-break-word">
                                                {fila.archivo.name}
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {nombreUso} ·{' '}
                                                {tamano(fila.archivo.size)} ·{' '}
                                                {fila.archivo.type ||
                                                    'Tipo sin identificar'}
                                            </p>
                                        </>
                                    ) : (
                                        <>
                                            <Label htmlFor={id + fila.clave}>
                                                Enlace externo · {nombreUso}
                                            </Label>
                                            <Input
                                                id={id + fila.clave}
                                                type="url"
                                                value={fila.url_externa}
                                                placeholder="Pega el enlace https:// del archivo"
                                                aria-invalid={Boolean(
                                                    errores[
                                                        ubicacion +
                                                            '.url_externa'
                                                    ],
                                                )}
                                                onChange={(evento) =>
                                                    actualizar({
                                                        ...adjuntos,
                                                        nuevos: adjuntos.nuevos.map(
                                                            (adjunto) =>
                                                                adjunto.clave ===
                                                                fila.clave
                                                                    ? {
                                                                          ...fila,
                                                                          url_externa:
                                                                              evento
                                                                                  .target
                                                                                  .value,
                                                                      }
                                                                    : adjunto,
                                                        ),
                                                    })
                                                }
                                            />
                                        </>
                                    )}
                                    <InputError
                                        message={
                                            errores[
                                                ubicacion + '.uso_archivo_id'
                                            ]
                                        }
                                    />
                                    <InputError
                                        message={
                                            errores[ubicacion + '.archivo']
                                        }
                                    />
                                    <InputError
                                        message={
                                            errores[ubicacion + '.url_externa']
                                        }
                                    />
                                    <InputError
                                        message={
                                            errores[ubicacion + '.reemplaza_id']
                                        }
                                    />
                                </div>
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="ghost"
                                    aria-label={
                                        'Quitar ' +
                                        (fila.archivo?.name ?? 'enlace')
                                    }
                                    onClick={() => quitarNuevo(fila)}
                                >
                                    <X />
                                </Button>
                            </li>
                        );
                    })}
                </ul>
            )}
        </section>
    );
}
