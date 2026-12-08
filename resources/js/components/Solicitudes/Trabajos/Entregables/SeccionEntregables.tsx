import { router } from '@inertiajs/react';
import { Pencil, Plus, Printer, Trash2 } from 'lucide-react';
import { useId, useRef, useState } from 'react';
import { fechaVisible } from '@/components/Solicitudes/Iniciativas/campos-iniciativa';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { descargar } from '@/routes/trabajos/entregables';
import type {
    DestinoEntregable,
    EntregablesTrabajoProps,
    EntregableTrabajo,
    EstadoDestino,
} from '@/types/Solicitudes/entregable';
import type { TrabajoGestion } from '@/types/Solicitudes/trabajo';
import AdjuntosEntregable from './AdjuntosEntregable';
import EntregableDialog from './EntregableDialog';
import OperacionEntregableDialog from './OperacionEntregableDialog';
import type { OperacionEntregable } from './OperacionEntregableDialog';
import PublicacionDialog from './PublicacionDialog';
import type { OperacionPublicacion } from './PublicacionDialog';
import PublicacionesEntregable from './PublicacionesEntregable';

type Dialogo =
    | { tipo: 'crear'; envio: string }
    | { tipo: 'editar'; id: number }
    | { tipo: 'operacion'; id: number; operacion: OperacionEntregable }
    | { tipo: 'nuevaPublicacion'; id: number; envio: string }
    | {
          tipo: 'publicacion';
          id: number;
          accion: OperacionPublicacion;
          publicacionId: number;
      };

const destinos: Record<
    DestinoEntregable,
    { etiqueta: string; estados: Record<EstadoDestino, string> }
> = {
    publicacion: {
        etiqueta: 'Publicación',
        estados: {
            no_aplica: 'No aplica',
            pendiente: 'Pendiente',
            realizado: 'Publicada',
        },
    },
    impresion: {
        etiqueta: 'Impresión',
        estados: {
            no_aplica: 'No aplica',
            pendiente: 'Pendiente',
            realizado: 'Impresa',
        },
    },
    entrega: {
        etiqueta: 'Entrega directa',
        estados: {
            no_aplica: 'No aplica',
            pendiente: 'Pendiente',
            realizado: 'Entregada',
        },
    },
};

function nuevoEnvio() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    const hex = Array.from(bytes, (byte, indice) => {
        if (indice === 6) byte = (byte & 0x0f) | 0x40;
        if (indice === 8) byte = (byte & 0x3f) | 0x80;
        return byte.toString(16).padStart(2, '0');
    }).join('');
    return [
        hex.slice(0, 8),
        hex.slice(8, 12),
        hex.slice(12, 16),
        hex.slice(16, 20),
        hex.slice(20),
    ].join('-');
}

function FichaEntregable({
    entregable,
    trabajo,
    hayPlataformas,
    abrir,
}: {
    entregable: EntregableTrabajo;
    trabajo: string;
    hayPlataformas: boolean;
    abrir: (dialogo: Dialogo, boton: HTMLButtonElement) => void;
}) {
    const { id, permisos } = entregable;
    const acciones = [
        {
            operacion: 'impresion',
            visible: permisos.registrarImpresion,
            icono: Printer,
            etiqueta: permisos.corregirImpresion
                ? 'Corregir impresión'
                : 'Registrar impresión',
        },
        {
            operacion: 'entrega',
            visible: permisos.registrarEntrega,
            etiqueta: 'Registrar entrega',
        },
        {
            operacion: 'eliminar',
            visible: permisos.eliminar,
            icono: Trash2,
            etiqueta: 'Eliminar',
        },
    ] as const;
    const datos = [
        ['Registrado por', entregable.creado_por],
        ['Cantidad impresa', entregable.cantidad_impresiones],
        [
            'Impreso el',
            entregable.fecha_impresion &&
                fechaVisible(entregable.fecha_impresion),
        ],
        ['Impreso por', entregable.impreso_por],
        [
            'Entregado el',
            entregable.fecha_entrega && fechaVisible(entregable.fecha_entrega),
        ],
        ['Entregado por', entregable.entregado_por],
    ] as const;

    return (
        <li className="grid min-w-0 gap-4 p-4">
            <div className="grid gap-2">
                <h3 className="font-semibold wrap-anywhere">
                    {entregable.nombre}
                </h3>
                {entregable.descripcion && (
                    <p className="text-sm wrap-anywhere whitespace-pre-wrap text-muted-foreground">
                        {entregable.descripcion}
                    </p>
                )}
                <dl className="grid max-w-lg grid-cols-3 gap-2">
                    {Object.entries(entregable.destinos).map(
                        ([clave, estado]) => {
                            const destino =
                                destinos[clave as DestinoEntregable];
                            return (
                                <div
                                    key={clave}
                                    className="grid content-start justify-items-start gap-1"
                                >
                                    <dt className="text-xs text-muted-foreground">
                                        {destino.etiqueta}
                                    </dt>
                                    <dd>
                                        <Badge
                                            variant={
                                                estado === 'realizado'
                                                    ? 'default'
                                                    : estado === 'pendiente'
                                                      ? 'secondary'
                                                      : 'outline'
                                            }
                                        >
                                            {destino.estados[estado]}
                                        </Badge>
                                    </dd>
                                </div>
                            );
                        },
                    )}
                </dl>
            </div>

            {datos.some(([, valor]) => valor !== null) && (
                <dl className="flex flex-wrap gap-x-5 gap-y-2 text-xs">
                    {datos.map(
                        ([etiqueta, valor]) =>
                            valor !== null && (
                                <div key={etiqueta}>
                                    <dt className="text-muted-foreground">
                                        {etiqueta}
                                    </dt>
                                    <dd className="font-medium">{valor}</dd>
                                </div>
                            ),
                    )}
                </dl>
            )}
            {entregable.observaciones && (
                <div className="grid gap-1 border-l-2 pl-3">
                    <h4 className="text-xs font-medium text-muted-foreground">
                        Observaciones internas
                    </h4>
                    <p className="text-sm wrap-anywhere whitespace-pre-wrap">
                        {entregable.observaciones}
                    </p>
                </div>
            )}
            {(permisos.editar || acciones.some(({ visible }) => visible)) && (
                <div className="flex flex-wrap gap-2">
                    {permisos.editar && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={(evento) =>
                                abrir(
                                    { tipo: 'editar', id },
                                    evento.currentTarget,
                                )
                            }
                        >
                            <Pencil /> Editar
                        </Button>
                    )}
                    {acciones.map(
                        ({ operacion, visible, etiqueta, ...accion }) => {
                            const Icono =
                                'icono' in accion ? accion.icono : null;
                            return (
                                visible && (
                                    <Button
                                        key={operacion}
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        onClick={(evento) =>
                                            abrir(
                                                {
                                                    tipo: 'operacion',
                                                    id,
                                                    operacion,
                                                },
                                                evento.currentTarget,
                                            )
                                        }
                                    >
                                        {Icono && <Icono />} {etiqueta}
                                    </Button>
                                )
                            );
                        },
                    )}
                </div>
            )}
            <div className="grid gap-2 border-t pt-3">
                <h4 className="text-sm font-medium">Archivos</h4>
                <AdjuntosEntregable
                    archivos={entregable.archivos}
                    descargar={(adjunto) =>
                        descargar.url([trabajo, id, adjunto])
                    }
                    mostrarVisibilidad
                />
            </div>
            <PublicacionesEntregable
                entregable={entregable}
                hayPlataformas={hayPlataformas}
                crear={(boton) =>
                    abrir(
                        { tipo: 'nuevaPublicacion', id, envio: nuevoEnvio() },
                        boton,
                    )
                }
                operar={(accion, publicacionId, boton) =>
                    abrir(
                        { tipo: 'publicacion', id, accion, publicacionId },
                        boton,
                    )
                }
            />
        </li>
    );
}

export default function SeccionEntregables({
    trabajo,
    puedeCrearEntregable,
    entregables,
    plataformas,
    usosEntregable,
    limitesEntregables,
    verInterno,
}: Omit<EntregablesTrabajoProps, 'puedeVerEntregables'> & {
    trabajo: TrabajoGestion;
    verInterno: boolean;
}) {
    const id = useId();
    const encabezado = useRef<HTMLHeadingElement>(null);
    const controlActivo = useRef<HTMLButtonElement>(null);
    const [dialogo, setDialogo] = useState<Dialogo | null>(null);
    const seleccionado =
        dialogo && 'id' in dialogo
            ? entregables.find(({ id }) => id === dialogo.id)
            : undefined;
    const publicacion =
        dialogo?.tipo === 'publicacion'
            ? seleccionado?.publicaciones.find(
                  ({ id }) => id === dialogo.publicacionId,
              )
            : undefined;

    function abrir(dialogo: Dialogo, boton: HTMLButtonElement) {
        controlActivo.current = boton;
        setDialogo(dialogo);
    }

    const cierre = {
        cerrar: () => setDialogo(null),
        devolverFoco: (evento: Event) => {
            evento.preventDefault();
            const control = controlActivo.current;
            (control?.isConnected && !control.disabled
                ? control
                : encabezado.current
            )?.focus();
        },
        recargar: () => {
            setDialogo(null);
            router.reload();
        },
    };

    return (
        <section
            aria-labelledby={id}
            className="min-w-0 rounded-lg border bg-card"
        >
            <div className="flex flex-wrap items-center justify-between gap-2 p-4">
                <h2
                    id={id}
                    ref={encabezado}
                    tabIndex={-1}
                    className="font-semibold"
                >
                    Entregables
                </h2>
                {puedeCrearEntregable && (
                    <Button
                        type="button"
                        size="sm"
                        onClick={(evento) =>
                            abrir(
                                { tipo: 'crear', envio: nuevoEnvio() },
                                evento.currentTarget,
                            )
                        }
                    >
                        <Plus /> Nuevo entregable
                    </Button>
                )}
            </div>
            {entregables.length === 0 ? (
                <p className="border-t p-4 text-sm text-muted-foreground">
                    Este trabajo aún no tiene entregables registrados.
                </p>
            ) : (
                <ul className="divide-y border-t">
                    {entregables.map((entregable) => (
                        <FichaEntregable
                            key={entregable.id}
                            trabajo={trabajo.codigo}
                            entregable={entregable}
                            hayPlataformas={plataformas.length > 0}
                            abrir={abrir}
                        />
                    ))}
                </ul>
            )}
            {(dialogo?.tipo === 'crear' ||
                (dialogo?.tipo === 'editar' &&
                    seleccionado?.permisos.editar)) && (
                <EntregableDialog
                    trabajo={trabajo}
                    entregable={seleccionado}
                    envio={dialogo.tipo === 'crear' ? dialogo.envio : undefined}
                    usos={usosEntregable}
                    limites={limitesEntregables}
                    verInterno={verInterno}
                    {...cierre}
                />
            )}
            {dialogo?.tipo === 'operacion' && seleccionado && (
                <OperacionEntregableDialog
                    trabajo={trabajo}
                    entregable={seleccionado}
                    operacion={dialogo.operacion}
                    {...cierre}
                />
            )}
            {dialogo?.tipo === 'nuevaPublicacion' &&
                seleccionado?.permisos.gestionarPublicaciones && (
                    <PublicacionDialog
                        trabajo={trabajo}
                        entregable={seleccionado}
                        plataformas={plataformas}
                        accion="crear"
                        envio={dialogo.envio}
                        {...cierre}
                    />
                )}
            {dialogo?.tipo === 'publicacion' && seleccionado && publicacion && (
                <PublicacionDialog
                    trabajo={trabajo}
                    entregable={seleccionado}
                    plataformas={plataformas}
                    accion={dialogo.accion}
                    publicacion={publicacion}
                    {...cierre}
                />
            )}
        </section>
    );
}
