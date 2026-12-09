import { useId, useState } from 'react';
import { claseControl } from '@/components/Solicitudes/CampoEditable';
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
import type { Catalogos } from '@/types/Solicitudes/iniciativa';
import type { AccionArchivo } from '@/types/Solicitudes/revision';
import { accionesArchivo } from './AvisoObservaciones';
import { opcionesTrabajo } from './campos-revision';
import type { DestinoRevision } from './campos-revision';

export type Borrador = {
    id: number;
    destino: DestinoRevision;
    descripcion: string;
};

export default function EditarObservacion({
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
