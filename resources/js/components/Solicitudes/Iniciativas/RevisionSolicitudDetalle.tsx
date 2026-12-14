import { Pencil, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import type {
    Catalogos,
    Formulario,
    IniciativaDetalle,
} from '@/types/Solicitudes/iniciativa';
import type { BorradorObservacion } from '@/types/Solicitudes/revision';
import { accionesArchivo } from './AvisoObservaciones';
import { etiquetaCampo } from './campos-revision';
import type { DestinoRevision } from './campos-revision';
import EditarObservacion from './EditarObservacion';
import type { Borrador } from './EditarObservacion';
import HistorialRevisiones from './HistorialRevisiones';
import ResolverSolicitudForm from './ResolverSolicitudForm';
import ResumenIniciativa from './ResumenIniciativa';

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
    trabajosAccesibles,
}: {
    iniciativa: IniciativaDetalle;
    catalogos: Catalogos;
    formulario: Formulario;
    trabajosAccesibles?: number[];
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
                trabajosAccesibles={trabajosAccesibles}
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
                <section className="grid gap-2 rounded-lg border bg-card p-3 sm:px-4">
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
