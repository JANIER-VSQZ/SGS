import { Link2, Paperclip } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import CampoEditable from '@/components/Solicitudes/CampoEditable';
import FilaAdjuntoNuevo from '@/components/Solicitudes/FilaAdjuntoNuevo';
import { Button } from '@/components/ui/button';
import { tamanoArchivo } from '@/lib/formato';
import type {
    AdjuntoNuevo,
    LimitesAdjuntos,
} from '@/types/Solicitudes/adjunto';
import type { Errores } from '@/types/Solicitudes/campo';
import type {
    ArchivoEntregable,
    UsoEntregable,
} from '@/types/Solicitudes/entregable';
import { DatosAdjunto } from './AdjuntosEntregable';

export type ArchivoEntregableNuevo = AdjuntoNuevo & { es_interno: boolean };

export default function ArchivosEntregableForm({
    existentes,
    nuevos,
    eliminados,
    usos,
    limites,
    errores,
    editable,
    permitirCompartir,
    cambiarNuevos,
    cambiarEliminados,
}: {
    existentes: ArchivoEntregable[];
    nuevos: ArchivoEntregableNuevo[];
    eliminados: number[];
    usos: UsoEntregable[];
    limites: LimitesAdjuntos;
    errores: Errores;
    editable: boolean;
    permitirCompartir: boolean;
    cambiarNuevos: (nuevos: ArchivoEntregableNuevo[]) => void;
    cambiarEliminados: (eliminados: number[]) => void;
}) {
    const id = useId();
    const selector = useRef<HTMLInputElement>(null);
    const siguienteClave = useRef(0);
    const [usoId, setUsoId] = useState<number>();
    const uso = usos.find(({ id }) => id === usoId) ?? usos[0];
    const cupo = limites.max_archivos - nuevos.length;

    function agregar(archivos: (File | null)[]) {
        if (!uso) return;

        cambiarNuevos([
            ...nuevos,
            ...archivos.map((archivo) => ({
                clave: String(siguienteClave.current++),
                uso_archivo_id: uso.id,
                archivo,
                url_externa: '',
                es_interno: true,
            })),
        ]);
    }

    function actualizar(clave: string, datos: Partial<ArchivoEntregableNuevo>) {
        cambiarNuevos(
            nuevos.map((fila) =>
                fila.clave === clave ? { ...fila, ...datos } : fila,
            ),
        );
    }

    return (
        <fieldset className="grid min-w-0 gap-3 rounded-md border p-3">
            <legend className="px-1 text-sm font-medium">
                Archivos del entregable
            </legend>
            {existentes.length > 0 && (
                <ul className="divide-y">
                    {existentes.map((archivo) => {
                        const retirado = eliminados.includes(archivo.id);

                        return (
                            <li
                                key={archivo.id}
                                className="flex flex-wrap items-center justify-between gap-2 py-2"
                            >
                                <div>
                                    <DatosAdjunto
                                        archivo={archivo}
                                        mostrarVisibilidad
                                    />
                                    {retirado && (
                                        <p className="text-xs text-muted-foreground">
                                            Se quitará al guardar.
                                        </p>
                                    )}
                                </div>
                                {editable && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        aria-label={
                                            (retirado
                                                ? 'Conservar '
                                                : 'Quitar ') + archivo.nombre
                                        }
                                        onClick={() =>
                                            cambiarEliminados(
                                                retirado
                                                    ? eliminados.filter(
                                                          (id) =>
                                                              id !== archivo.id,
                                                      )
                                                    : [
                                                          ...eliminados,
                                                          archivo.id,
                                                      ],
                                            )
                                        }
                                    >
                                        {retirado ? 'Conservar' : 'Quitar'}
                                    </Button>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
            {!editable && (
                <p className="text-sm text-muted-foreground">
                    Los archivos se conservan después de imprimir, entregar o
                    publicar el producto.
                </p>
            )}
            {editable && permitirCompartir && (
                <p className="text-sm text-muted-foreground">
                    El solicitante verá los archivos compartidos al guardar.
                    Elige al menos uno antes de imprimir o confirmar una
                    publicación.
                </p>
            )}
            {editable && uso && (
                <>
                    <CampoEditable
                        campo={{
                            nombre: 'uso',
                            etiqueta: 'Uso del archivo que vas a agregar',
                            tipo: 'select',
                            opciones: usos,
                        }}
                        valor={uso.id}
                        onChange={(valor) => setUsoId(Number(valor))}
                    />
                    <div className="flex flex-wrap gap-2">
                        <input
                            ref={selector}
                            type="file"
                            multiple
                            hidden
                            accept={limites.extensiones
                                .map((extension) => '.' + extension)
                                .join(',')}
                            onChange={(evento) => {
                                agregar(
                                    Array.from(
                                        evento.currentTarget.files ?? [],
                                    ),
                                );
                                evento.currentTarget.value = '';
                            }}
                        />
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            disabled={cupo <= 0}
                            onClick={() => selector.current?.click()}
                        >
                            <Paperclip /> Agregar archivos
                        </Button>
                        {uso.permite_enlace_externo && (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                disabled={cupo <= 0}
                                onClick={() => agregar([null])}
                            >
                                <Link2 /> Agregar enlace
                            </Button>
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        Hasta {tamanoArchivo(limites.max_archivo_kb * 1024)} por
                        archivo y {tamanoArchivo(limites.max_total_kb * 1024)}{' '}
                        en total por carga.
                    </p>
                </>
            )}
            {editable && !uso && (
                <p className="text-sm text-muted-foreground">
                    Este tipo de trabajo no tiene usos de archivo disponibles.
                </p>
            )}
            {nuevos.length > 0 && (
                <ul className="divide-y">
                    {nuevos.map((fila, indice) => (
                        <FilaAdjuntoNuevo
                            key={fila.clave}
                            fila={fila}
                            id={id + '-' + fila.clave}
                            ubicacion={'archivos.' + indice}
                            nombreUso={
                                usos.find(
                                    ({ id }) => id === fila.uso_archivo_id,
                                )?.nombre ?? 'Archivo'
                            }
                            errores={errores}
                            cambiarEnlace={(url_externa) =>
                                actualizar(fila.clave, { url_externa })
                            }
                            quitar={() =>
                                cambiarNuevos(
                                    nuevos.filter(
                                        ({ clave }) => clave !== fila.clave,
                                    ),
                                )
                            }
                        >
                            {permitirCompartir && (
                                <CampoEditable
                                    campo={{
                                        nombre: 'es_interno',
                                        etiqueta:
                                            'Compartir con el solicitante',
                                        tipo: 'boolean',
                                    }}
                                    valor={!fila.es_interno}
                                    onChange={(valor) =>
                                        actualizar(fila.clave, {
                                            es_interno: valor !== true,
                                        })
                                    }
                                />
                            )}
                            <InputError
                                message={
                                    errores[
                                        'archivos.' + indice + '.es_interno'
                                    ]
                                }
                            />
                        </FilaAdjuntoNuevo>
                    ))}
                </ul>
            )}
            <InputError message={errores.archivos} />
            <InputError message={errores.archivos_eliminados} />
        </fieldset>
    );
}
