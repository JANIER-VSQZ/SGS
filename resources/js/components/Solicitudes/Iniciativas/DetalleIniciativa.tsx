import { ChevronDown } from 'lucide-react';
import HistorialEventos from '@/components/Solicitudes/HistorialEventos';
import { origenes } from '@/components/Solicitudes/opciones-trabajo';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import type {
    Catalogos,
    EventoIniciativa,
    Formulario,
    IniciativaDetalle,
    Persona,
    SeguimientoTrabajo,
} from '@/types/Solicitudes/iniciativa';
import AvanceEjecucion from './AvanceEjecucion';
import BotonObservar from './BotonObservar';
import { CamposLectura } from './Campos';
import { camposGenerales, camposPlanificacion } from './campos-iniciativa';
import type { DestinoRevision } from './campos-revision';
import HistorialRevisiones from './HistorialRevisiones';
import SeccionAdjuntosLectura from './SeccionAdjuntosLectura';
import TrabajoIniciativaLectura from './TrabajoIniciativaLectura';

export default function DetalleIniciativa({
    iniciativa,
    catalogos,
    formulario,
    persona,
    idIniciativa = iniciativa?.id,
    trabajosAccesibles = [],
    seguimientoTrabajos = [],
    mostrarAprobacion = false,
    observar,
    confirmadas,
    alternarConfirmacion,
}: {
    iniciativa?: IniciativaDetalle;
    catalogos: Catalogos;
    formulario: Formulario;
    persona?: Persona;
    idIniciativa?: number;
    trabajosAccesibles?: number[];
    seguimientoTrabajos?: SeguimientoTrabajo[];
    mostrarAprobacion?: boolean;
    observar?: (destino: DestinoRevision) => void;
    confirmadas?: number[];
    alternarConfirmacion?: (id: number, valor: boolean) => void;
}) {
    const campos = camposGenerales(catalogos);
    const objetivo = campos.find(
        ({ nombre }) => nombre === 'objetivo_comunicacional',
    );
    const camposAdicionales = campos.filter(
        (campo) =>
            campo.nombre !== 'objetivo_comunicacional' &&
            (!iniciativa ||
                observar ||
                !['nombre_actividad', 'proyecto_id'].includes(campo.nombre)),
    );
    if (formulario.origen === 'planificacion') {
        camposAdicionales.push(...camposPlanificacion(catalogos));
    }
    const valores = { ...formulario.general, ...formulario.planificacion };
    const observarCampo =
        observar &&
        ((etiqueta: string, campo: string) => (
            <BotonObservar
                etiqueta={etiqueta}
                agregar={() => observar({ tipo: 'campo', campo, etiqueta })}
            />
        ));

    return (
        <>
            <div className="@container min-w-0">
                <div className="grid min-w-0 items-start gap-4 @4xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)]">
                    <div className="grid min-w-0 gap-4">
                        <section className="grid gap-2 rounded-xl border bg-card p-4 sm:p-5">
                            <div className="flex items-center justify-between gap-2">
                                <h2 className="text-lg leading-snug font-semibold">
                                    Objetivo comunicacional
                                </h2>
                                {objetivo &&
                                    observarCampo?.(
                                        objetivo.etiqueta,
                                        objetivo.nombre,
                                    )}
                            </div>
                            <p className="text-sm leading-relaxed wrap-anywhere whitespace-pre-wrap text-muted-foreground">
                                {String(
                                    formulario.general
                                        .objetivo_comunicacional ||
                                        'Sin objetivo registrado.',
                                )}
                            </p>
                        </section>

                        <section className="grid gap-4 rounded-xl border bg-card p-4 sm:p-5">
                            <h2 className="flex flex-wrap items-center gap-2 text-lg leading-snug font-semibold">
                                Trabajos comunicacionales
                                <span className="rounded-full bg-green-soft px-2.5 py-0.5 text-xs text-green-dark tabular-nums">
                                    {formulario.trabajos.length}
                                </span>
                            </h2>
                            {iniciativa && (
                                <AvanceEjecucion
                                    resumen={iniciativa.resumen_ejecucion}
                                    enDetalle
                                    desglose
                                />
                            )}
                            {!iniciativa &&
                                formulario.trabajos.length === 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        Sin trabajos registrados.
                                    </p>
                                )}
                            {formulario.trabajos.length > 0 && (
                                <div className="grid min-w-0 gap-2.5">
                                    {formulario.trabajos.map(
                                        (trabajo, indice) => {
                                            const detalle =
                                                iniciativa?.trabajos.find(
                                                    ({ id }) =>
                                                        id === trabajo.id,
                                                );

                                            return (
                                                <TrabajoIniciativaLectura
                                                    key={trabajo.clave}
                                                    trabajo={trabajo}
                                                    servicio={catalogos.servicios.find(
                                                        ({ id }) =>
                                                            id ===
                                                            trabajo.servicio,
                                                    )}
                                                    detalle={detalle}
                                                    catalogos={catalogos}
                                                    iniciativa={idIniciativa}
                                                    observar={observar}
                                                    puedeAbrirTrabajo={
                                                        detalle !== undefined &&
                                                        trabajosAccesibles.includes(
                                                            detalle.id,
                                                        )
                                                    }
                                                    ficha={{
                                                        abierta: indice === 0,
                                                        mostrarAprobacion,
                                                        seguimiento:
                                                            seguimientoTrabajos.find(
                                                                ({ id }) =>
                                                                    id ===
                                                                    trabajo.id,
                                                            ),
                                                    }}
                                                    compacto
                                                />
                                            );
                                        },
                                    )}
                                </div>
                            )}
                        </section>

                        <SeccionAdjuntosLectura
                            adjuntos={formulario.adjuntos}
                            iniciativa={idIniciativa}
                            observar={observar}
                            compacto
                            panel
                        />

                        {(observar ||
                            camposAdicionales.some(
                                ({ nombre }) => valores[nombre],
                            )) && (
                            <details
                                className="group rounded-xl border bg-card"
                                open={
                                    !iniciativa || observar ? true : undefined
                                }
                            >
                                <summary className="flex cursor-pointer list-none items-center gap-2 rounded-xl px-4 py-3.5 hover:bg-muted/40 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring sm:px-5 [&::-webkit-details-marker]:hidden">
                                    <ChevronDown
                                        aria-hidden="true"
                                        className="size-4 shrink-0 -rotate-90 text-muted-foreground group-open:rotate-0"
                                    />
                                    <span className="font-semibold">
                                        Más detalles de la iniciativa
                                    </span>
                                </summary>
                                <div className="border-t p-4 sm:px-5">
                                    <CamposLectura
                                        campos={camposAdicionales}
                                        valores={valores}
                                        compacto
                                        accion={
                                            observarCampo &&
                                            ((campo) =>
                                                observarCampo(
                                                    campo.etiqueta,
                                                    campo.nombre,
                                                ))
                                        }
                                    />
                                </div>
                            </details>
                        )}
                    </div>

                    <aside className="grid min-w-0 gap-4">
                        <InformacionGeneral
                            origen={formulario.origen}
                            persona={persona}
                            iniciativa={iniciativa}
                            observar={observar}
                        />
                        {iniciativa && (
                            <>
                                <HistorialActividad
                                    eventos={iniciativa.historial}
                                />
                                <HistorialEventos
                                    titulo="Observaciones registradas"
                                    eventos={iniciativa.comentarios}
                                />
                            </>
                        )}
                    </aside>
                </div>
            </div>

            {iniciativa && (
                <HistorialRevisiones
                    revisiones={iniciativa.revisiones}
                    trabajos={iniciativa.trabajos}
                    catalogos={catalogos}
                    confirmadas={confirmadas}
                    alternar={alternarConfirmacion}
                />
            )}
        </>
    );
}

function InformacionGeneral({
    iniciativa,
    persona,
    origen,
    observar,
}: {
    iniciativa?: IniciativaDetalle;
    persona?: Persona;
    origen: Formulario['origen'];
    observar?: (destino: DestinoRevision) => void;
}) {
    const esSolicitud = origen === 'solicitud';
    const nombreOrigen = origenes.find(({ id }) => id === origen)?.nombre;
    const cuenta = iniciativa?.persona ?? persona?.nombre;
    const nombre = iniciativa?.empleado ?? persona?.empleado ?? cuenta;
    const datos = [
        { etiqueta: 'Origen', valor: nombreOrigen },
        {
            etiqueta: esSolicitud ? 'Solicitante' : 'Registrado por',
            valor: nombre ?? '—',
        },
        {
            etiqueta: 'Cuenta de usuario',
            valor: nombre !== cuenta ? cuenta : null,
        },
        {
            etiqueta: 'Registrado por',
            valor:
                esSolicitud && iniciativa?.creador !== nombre
                    ? iniciativa?.creador
                    : null,
        },
        {
            etiqueta: 'Registro',
            valor: iniciativa && fechaVisible(iniciativa.fecha_registro),
        },
        {
            etiqueta: 'Envío',
            valor: iniciativa?.fecha_envio
                ? fechaVisible(iniciativa.fecha_envio)
                : null,
        },
    ];

    return (
        <section className="grid gap-2 rounded-xl border bg-card p-4 sm:p-5">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <h2 className="text-lg leading-snug font-semibold">
                    Información general
                </h2>
                {observar && (
                    <Button
                        size="sm"
                        type="button"
                        variant="outline"
                        onClick={() =>
                            observar({
                                tipo: 'general',
                                etiqueta: 'Observación general',
                            })
                        }
                    >
                        Observación general
                    </Button>
                )}
            </div>
            <dl className="divide-y text-sm wrap-anywhere">
                {datos
                    .filter(({ valor }) => valor)
                    .map(({ etiqueta, valor }) => (
                        <div
                            key={etiqueta}
                            className="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-3 py-2 first:pt-1 last:pb-0"
                        >
                            <dt className="text-muted-foreground">
                                {etiqueta}
                            </dt>
                            <dd className="font-medium">{valor}</dd>
                        </div>
                    ))}
            </dl>
        </section>
    );
}

function HistorialActividad({ eventos }: { eventos: EventoIniciativa[] }) {
    return (
        <section className="grid gap-4 rounded-xl border bg-card p-4 sm:p-5">
            <h2 className="text-lg leading-snug font-semibold">
                Historial de actividad
            </h2>
            {eventos.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Sin actividad registrada.
                </p>
            ) : (
                <ol className="ml-1 border-s">
                    {eventos.map(({ id, descripcion, persona, fecha }) => (
                        <li key={id} className="relative ps-4 pb-4 last:pb-0">
                            <span
                                aria-hidden="true"
                                className="absolute start-0 top-1.5 size-2 -translate-x-1/2 rounded-full bg-green-dark ring-4 ring-card"
                            />
                            <p className="text-sm font-medium wrap-anywhere whitespace-pre-wrap">
                                {descripcion}
                            </p>
                            {persona && (
                                <p className="mt-0.5 text-sm wrap-anywhere text-muted-foreground">
                                    {persona}
                                </p>
                            )}
                            {fecha && (
                                <time
                                    dateTime={fecha}
                                    className="block text-xs text-muted-foreground"
                                >
                                    {fechaVisible(fecha)}
                                </time>
                            )}
                        </li>
                    ))}
                </ol>
            )}
        </section>
    );
}
