import { ExternalLink, Plus } from 'lucide-react';
import { estadosPublicacion } from '@/components/Solicitudes/opciones-trabajo';
import BadgeEstado from '@/components/badge-estado';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import type { EntregableTrabajo } from '@/types/Solicitudes/entregable';
import { anclaEntregable } from './anclas';
import type { OperacionPublicacion } from './PublicacionDialog';

const acciones = [
    { permiso: 'editar', etiqueta: 'Editar' },
    { permiso: 'confirmar', etiqueta: 'Confirmar publicación' },
    { permiso: 'cancelar', etiqueta: 'Cancelar publicación' },
] as const;

export default function PublicacionesEntregable({
    entregable,
    hayPlataformas,
    crear,
    operar,
}: {
    entregable: EntregableTrabajo;
    hayPlataformas: boolean;
    crear: (boton: HTMLButtonElement) => void;
    operar: (
        accion: OperacionPublicacion,
        id: number,
        boton: HTMLButtonElement,
    ) => void;
}) {
    const { publicaciones, permisos } = entregable;

    if (!entregable.se_publica && publicaciones.length === 0) return null;

    return (
        <div className="grid gap-2">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h4 className="text-sm font-medium">Publicaciones</h4>
                {permisos.gestionarPublicaciones && (
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        disabled={!hayPlataformas}
                        onClick={(evento) => crear(evento.currentTarget)}
                    >
                        <Plus /> Nueva publicación
                    </Button>
                )}
            </div>
            {permisos.gestionarPublicaciones && !hayPlataformas && (
                <p className="text-sm text-muted-foreground">
                    No hay plataformas activas para registrar publicaciones.
                </p>
            )}
            {publicaciones.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    Aún no hay publicaciones registradas.
                </p>
            )}
            {publicaciones.length > 0 && (
                <ul className="grid gap-2">
                    {publicaciones.map((publicacion) => (
                        <li
                            key={publicacion.id}
                            id={anclaEntregable('publicacion', publicacion.id)}
                            className="grid scroll-mt-20 gap-2 rounded-md border bg-muted/25 p-3 target:ring-2 target:ring-ring"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <p className="text-sm font-medium wrap-anywhere">
                                    {publicacion.plataforma}
                                </p>
                                <BadgeEstado
                                    estado={publicacion.estado}
                                    variant={
                                        publicacion.estado === 'publicada'
                                            ? 'default'
                                            : 'secondary'
                                    }
                                >
                                    {publicacion.estado
                                        ? estadosPublicacion[publicacion.estado]
                                        : 'Sin estado'}
                                </BadgeEstado>
                            </div>
                            {(publicacion.fecha_programada ||
                                publicacion.fecha_publicacion ||
                                publicacion.responsable ||
                                publicacion.publicador) && (
                                <dl className="flex flex-wrap gap-x-4 gap-y-1 text-xs">
                                    {(
                                        [
                                            [
                                                'Programada para',
                                                publicacion.fecha_programada &&
                                                    fechaVisible(
                                                        publicacion.fecha_programada,
                                                    ),
                                            ],
                                            [
                                                'Publicada el',
                                                publicacion.fecha_publicacion &&
                                                    fechaVisible(
                                                        publicacion.fecha_publicacion,
                                                    ),
                                            ],
                                            [
                                                'Responsable',
                                                publicacion.responsable,
                                            ],
                                            [
                                                'Publicada por',
                                                publicacion.publicador,
                                            ],
                                        ] as const
                                    ).map(
                                        ([etiqueta, valor]) =>
                                            valor && (
                                                <div key={etiqueta}>
                                                    <dt className="text-muted-foreground">
                                                        {etiqueta}
                                                    </dt>
                                                    <dd className="font-medium">
                                                        {valor}
                                                    </dd>
                                                </div>
                                            ),
                                    )}
                                </dl>
                            )}
                            {publicacion.texto_publicacion && (
                                <p className="text-sm wrap-anywhere whitespace-pre-wrap">
                                    {publicacion.texto_publicacion}
                                </p>
                            )}
                            {publicacion.observaciones && (
                                <p className="text-sm wrap-anywhere whitespace-pre-wrap text-muted-foreground">
                                    {publicacion.observaciones}
                                </p>
                            )}
                            {publicacion.url_publicacion && (
                                <div>
                                    <a
                                        href={publicacion.url_publicacion}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="inline-flex items-center gap-1.5 text-sm font-medium underline underline-offset-2"
                                    >
                                        Ver publicación
                                        <ExternalLink
                                            aria-hidden="true"
                                            className="size-3.5"
                                        />
                                        <span className="sr-only">
                                            {' '}
                                            (se abre en otra pestaña)
                                        </span>
                                    </a>
                                </div>
                            )}
                            {acciones.some(
                                ({ permiso }) => publicacion.permisos[permiso],
                            ) && (
                                <div className="flex flex-wrap gap-2">
                                    {acciones.map(
                                        ({ permiso, etiqueta }) =>
                                            publicacion.permisos[permiso] && (
                                                <Button
                                                    key={permiso}
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={(evento) =>
                                                        operar(
                                                            permiso,
                                                            publicacion.id,
                                                            evento.currentTarget,
                                                        )
                                                    }
                                                >
                                                    {etiqueta}
                                                </Button>
                                            ),
                                    )}
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}
        </div>
    );
}
