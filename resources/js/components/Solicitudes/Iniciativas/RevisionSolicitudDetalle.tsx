import { Pencil, Trash2 } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import type {
    Catalogos,
    Formulario,
    IniciativaDetalle,
} from '@/types/Solicitudes/iniciativa';
import type {
    AccionArchivo,
    BorradorObservacion,
} from '@/types/Solicitudes/revision';
import { accionesArchivo } from './AvisoObservaciones';
import { claseControl } from './Campos';
import { etiquetaCampo, opcionesTrabajo } from './campos-revision';
import type { DestinoRevision } from './campos-revision';
import HistorialRevisiones from './HistorialRevisiones';
import ResolverSolicitudForm from './ResolverSolicitudForm';
import ResumenIniciativa from './ResumenIniciativa';

type Borrador = { id: number; destino: DestinoRevision; descripcion: string };

function EditarObservacion({
    borrador,
    catalogos,
    cerrar,
    guardar,
}: {
    borrador: Borrador;
    catalogos: Catalogos;
    cerrar: () => void;
    guardar: (borrador: Borrador) => void;
}) {
    const [actual, setActual] = useState(borrador);
    const id = useId();
    const destino = actual.destino;
    return (
        <Dialog open onOpenChange={(abierto) => !abierto && cerrar()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Observación de revisión</DialogTitle>
                    <DialogDescription>{destino.etiqueta}</DialogDescription>
                </DialogHeader>
                <form
                    className="grid gap-3"
                    onSubmit={(evento) => {
                        evento.preventDefault();
                        if (actual.descripcion.trim()) {
                            guardar({
                                ...actual,
                                descripcion: actual.descripcion.trim(),
                            });
                        }
                    }}
                >
                    {destino.tipo === 'trabajo' && (
                        <div className="grid gap-2">
                            <Label htmlFor={id + '-campo'}>
                                Campo del trabajo
                            </Label>
                            <select
                                id={id + '-campo'}
                                className={claseControl}
                                value={destino.campo ?? ''}
                                onChange={(evento) =>
                                    setActual({
                                        ...actual,
                                        destino: {
                                            ...destino,
                                            campo:
                                                evento.target.value ||
                                                undefined,
                                        },
                                    })
                                }
                            >
                                <option value="">Trabajo completo</option>
                                {opcionesTrabajo(
                                    catalogos,
                                    destino.servicio,
                                ).map((campo) => (
                                    <option
                                        key={campo.nombre}
                                        value={campo.nombre}
                                    >
                                        {campo.etiqueta}
                                    </option>
                                ))}
                            </select>
                        </div>
                    )}
                    {destino.tipo === 'archivo' && (
                        <div className="grid gap-2">
                            <Label htmlFor={id + '-accion'}>
                                Acción solicitada
                            </Label>
                            <select
                                id={id + '-accion'}
                                className={claseControl}
                                value={destino.accion_archivo ?? 'revisar'}
                                onChange={(evento) =>
                                    setActual({
                                        ...actual,
                                        destino: {
                                            ...destino,
                                            accion_archivo: evento.target
                                                .value as AccionArchivo,
                                        },
                                    })
                                }
                            >
                                {Object.entries(accionesArchivo).map(
                                    ([valor, etiqueta]) => (
                                        <option key={valor} value={valor}>
                                            {etiqueta}
                                        </option>
                                    ),
                                )}
                            </select>
                        </div>
                    )}
                    <div className="grid gap-2">
                        <Label htmlFor={id + '-descripcion'}>
                            Cambio requerido
                        </Label>
                        <textarea
                            id={id + '-descripcion'}
                            className={claseControl}
                            value={actual.descripcion}
                            maxLength={3000}
                            required
                            rows={4}
                            onChange={(evento) =>
                                setActual({
                                    ...actual,
                                    descripcion: evento.target.value,
                                })
                            }
                        />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={cerrar}
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            disabled={!actual.descripcion.trim()}
                        >
                            Listo
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

function etiquetaBorrador(destino: DestinoRevision, catalogos: Catalogos) {
    return [
        destino.etiqueta,
        destino.tipo === 'trabajo' &&
            destino.campo &&
            etiquetaCampo(catalogos, destino.campo),
        destino.accion_archivo && accionesArchivo[destino.accion_archivo],
    ]
        .filter(Boolean)
        .join(' · ');
}

export default function RevisionSolicitudDetalle({
    iniciativa,
    catalogos,
    formulario,
    evaluacion,
}: {
    iniciativa: IniciativaDetalle;
    catalogos: Catalogos;
    formulario: Formulario;
    evaluacion: {
        version: number;
        cantidad: number;
        puedeSolicitarCambios: boolean;
    };
}) {
    const consecutivo = useRef(0);
    const [borradores, setBorradores] = useState<Borrador[]>([]);
    const [editando, setEditando] = useState<Borrador | null>(null);
    const [confirmadas, setConfirmadas] = useState<number[]>([]);
    const puedeDecidir = evaluacion.cantidad > 0;
    const puedeObservar = puedeDecidir && evaluacion.puedeSolicitarCambios;
    const pendientes = iniciativa.revisiones
        .filter((revision) => revision.reenvio)
        .flatMap((revision) =>
            revision.observaciones.filter(
                (observacion) => observacion.estado !== 'resuelta',
            ),
        );

    function agregar(destino: DestinoRevision) {
        consecutivo.current += 1;
        setEditando({ destino, id: consecutivo.current, descripcion: '' });
    }

    function guardar(borrador: Borrador) {
        setBorradores((lista) =>
            lista.some(({ id }) => id === borrador.id)
                ? lista.map((item) =>
                      item.id === borrador.id ? borrador : item,
                  )
                : [...lista, borrador],
        );
        setEditando(null);
    }

    const observaciones = borradores.map(
        ({ destino, descripcion }): BorradorObservacion => ({
            tipo: destino.tipo,
            campo: destino.campo,
            trabajo_id: destino.trabajo_id,
            adjunto_id: destino.adjunto_id,
            accion_archivo: destino.accion_archivo,
            descripcion,
        }),
    );

    return (
        <>
            <ResumenIniciativa
                formulario={formulario}
                catalogos={catalogos}
                persona={{
                    nombre: iniciativa.persona,
                    empleado: iniciativa.empleado,
                }}
                registro={iniciativa}
                observar={puedeObservar ? agregar : undefined}
            />
            <HistorialRevisiones
                revisiones={iniciativa.revisiones}
                trabajos={iniciativa.trabajos}
                catalogos={catalogos}
                confirmadas={confirmadas}
                alternar={
                    puedeDecidir
                        ? (id, valor) =>
                              setConfirmadas((ids) =>
                                  valor
                                      ? [...ids, id]
                                      : ids.filter((actual) => actual !== id),
                              )
                        : undefined
                }
            />
            {puedeObservar && borradores.length > 0 && (
                <section className="grid gap-2 rounded-lg border p-4 sm:p-5">
                    <h2 className="font-semibold">Observaciones para enviar</h2>
                    <ul className="divide-y">
                        {borradores.map((borrador) => (
                            <li
                                key={borrador.id}
                                className="flex flex-wrap justify-between gap-2 py-2 text-sm"
                            >
                                <div className="min-w-0 flex-1">
                                    <p className="font-medium wrap-break-word">
                                        {etiquetaBorrador(
                                            borrador.destino,
                                            catalogos,
                                        )}
                                    </p>
                                    <p className="wrap-break-word whitespace-pre-wrap">
                                        {borrador.descripcion}
                                    </p>
                                </div>
                                <div className="flex gap-1">
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Editar observación"
                                        onClick={() => setEditando(borrador)}
                                    >
                                        <Pencil />
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Quitar observación"
                                        onClick={() =>
                                            setBorradores((lista) =>
                                                lista.filter(
                                                    ({ id }) =>
                                                        id !== borrador.id,
                                                ),
                                            )
                                        }
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                </section>
            )}
            <ResolverSolicitudForm
                {...evaluacion}
                codigo={iniciativa.codigo}
                observaciones={observaciones}
                resumen={borradores.map(
                    (borrador) =>
                        etiquetaBorrador(borrador.destino, catalogos) +
                        ' · ' +
                        borrador.descripcion,
                )}
                confirmadas={confirmadas}
                pendientes={pendientes.length}
                alGuardar={() => {
                    setBorradores([]);
                    setConfirmadas([]);
                }}
            />
            {editando && (
                <EditarObservacion
                    key={editando.id}
                    borrador={editando}
                    catalogos={catalogos}
                    cerrar={() => setEditando(null)}
                    guardar={guardar}
                />
            )}
        </>
    );
}
