import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ArrowLeft, CalendarClock, UserPlus, XCircle } from 'lucide-react';
import { useRef, useState } from 'react';
import {
    fechaVisible,
    origenes,
} from '@/components/Solicitudes/Iniciativas/campos-iniciativa';
import { EstadoEjecucion } from '@/components/Solicitudes/Iniciativas/EstadosTrabajo';
import { trabajoFormulario } from '@/components/Solicitudes/Iniciativas/formulario-iniciativa';
import TrabajoIniciativaLectura from '@/components/Solicitudes/Iniciativas/TrabajoIniciativaLectura';
import AlertaPlazo from '@/components/Solicitudes/Trabajos/AlertaPlazo';
import AsignarResponsablesDialog from '@/components/Solicitudes/Trabajos/AsignarResponsablesDialog';
import CambiarEjecucionDialog from '@/components/Solicitudes/Trabajos/CambiarEjecucionDialog';
import SeccionEntregables from '@/components/Solicitudes/Trabajos/Entregables/SeccionEntregables';
import ProgramarTrabajoDialog from '@/components/Solicitudes/Trabajos/ProgramarTrabajoDialog';
import {
    EquipoTrabajo,
    SeguimientoTrabajo,
} from '@/components/Solicitudes/Trabajos/SeguimientoTrabajo';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { show as mostrarIniciativa } from '@/routes/iniciativas';
import { index, mis, show } from '@/routes/trabajos';
import type {
    AccionEjecucion,
    TrabajoDetalleProps,
} from '@/types/Solicitudes/trabajo';

type Dialogo =
    | { tipo: 'asignar' | 'programar' }
    | { tipo: 'ejecucion'; accion: AccionEjecucion };

const accionesPorEstado: Partial<Record<string, AccionEjecucion[]>> = {
    sin_iniciar: [{ etiqueta: 'Iniciar', destino: 'en_curso' }],
    en_curso: [
        { etiqueta: 'Pausar', destino: 'en_pausa' },
        { etiqueta: 'Finalizar', destino: 'terminado' },
    ],
    en_pausa: [{ etiqueta: 'Reanudar', destino: 'en_curso' }],
};

export default function Show({
    trabajo,
    catalogos,
    candidatos,
    permisos,
    desdeMisTrabajos,
    puedeVerEntregables,
    ...datosEntregables
}: TrabajoDetalleProps) {
    const [dialogo, setDialogo] = useState<Dialogo | null>(null);
    const encabezado = useRef<HTMLHeadingElement>(null);
    const controlActivo = useRef<HTMLButtonElement>(null);
    const listado = desdeMisTrabajos
        ? { title: 'Mis trabajos', href: mis() }
        : { title: 'Trabajos', href: index() };
    const acciones = permisos.ejecutar
        ? (accionesPorEstado[trabajo.estado_ejecucion] ?? [])
        : [];
    const servicio = catalogos.servicios.find(
        ({ id }) => id === trabajo.tipo_servicio_id,
    );
    const origen = origenes.find(
        ({ id }) => id === trabajo.iniciativa.origen,
    )?.nombre;
    useFlashToast();

    setLayoutProps({
        breadcrumbs: [
            listado,
            {
                title: trabajo.titulo,
                href: show(trabajo.codigo, {
                    query: desdeMisTrabajos ? { desde: 'mis' } : {},
                }),
            },
        ],
    });

    function abrir(dialogo: Dialogo, boton: HTMLButtonElement) {
        controlActivo.current = boton;
        setDialogo(dialogo);
    }

    const cierre = {
        cerrar: () => setDialogo(null),
        devolverFoco: (evento: Event) => {
            evento.preventDefault();
            const control = controlActivo.current;
            (control?.isConnected ? control : encabezado.current)?.focus();
        },
    };
    const fechas = [
        { etiqueta: 'Inicio previsto', fecha: trabajo.fecha_inicio_programada },
        { etiqueta: 'Entrega acordada', fecha: trabajo.fecha_entrega_acordada },
        { etiqueta: 'Inicio real', fecha: trabajo.fecha_inicio_real },
        { etiqueta: 'Finalización real', fecha: trabajo.fecha_finalizacion },
        ...(trabajo.fecha_cancelacion
            ? [{ etiqueta: 'Cancelación', fecha: trabajo.fecha_cancelacion }]
            : []),
    ];

    return (
        <main className="mx-auto flex w-full max-w-6xl min-w-0 flex-col gap-5 p-4 sm:p-6">
            <Head title={trabajo.titulo} />
            <Link
                href={listado.href}
                className="flex w-fit items-center gap-1.5 rounded-sm text-sm text-muted-foreground hover:text-foreground focus-visible:outline-2 focus-visible:outline-ring"
            >
                <ArrowLeft aria-hidden="true" className="size-4" /> Volver a{' '}
                {desdeMisTrabajos ? 'mis trabajos' : 'trabajos'}
            </Link>
            <header className="flex flex-wrap items-start justify-between gap-4">
                <div className="grid min-w-0 gap-2">
                    <p className="text-xs font-medium text-muted-foreground">
                        {trabajo.servicio}
                    </p>
                    <h1
                        ref={encabezado}
                        tabIndex={-1}
                        className="text-2xl font-semibold tracking-tight wrap-anywhere"
                    >
                        {trabajo.titulo}
                    </h1>
                    <p className="text-sm wrap-anywhere text-muted-foreground">
                        {origen} ·{' '}
                        {permisos.verIniciativa ? (
                            <Link
                                href={mostrarIniciativa(
                                    trabajo.iniciativa.codigo,
                                )}
                                className="font-medium text-foreground underline underline-offset-2"
                            >
                                {trabajo.iniciativa.titulo}
                            </Link>
                        ) : (
                            trabajo.iniciativa.titulo
                        )}
                    </p>
                    <div className="flex flex-wrap gap-2">
                        <EstadoEjecucion estado={trabajo.estado_ejecucion} />
                        <AlertaPlazo {...trabajo} />
                    </div>
                </div>
                {(acciones.length > 0 || permisos.cancelar) && (
                    <div
                        className="flex flex-wrap gap-2"
                        aria-label="Acciones de ejecución"
                        role="group"
                    >
                        {acciones.map((accion) => (
                            <Button
                                key={accion.destino}
                                type="button"
                                variant={
                                    accion.destino === 'en_pausa'
                                        ? 'outline'
                                        : 'default'
                                }
                                onClick={(evento) =>
                                    abrir(
                                        { tipo: 'ejecucion', accion },
                                        evento.currentTarget,
                                    )
                                }
                            >
                                {accion.etiqueta}
                            </Button>
                        ))}
                        {permisos.cancelar && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={(evento) =>
                                    abrir(
                                        {
                                            tipo: 'ejecucion',
                                            accion: {
                                                etiqueta: 'Cancelar',
                                                destino: 'cancelado',
                                            },
                                        },
                                        evento.currentTarget,
                                    )
                                }
                            >
                                <XCircle aria-hidden="true" /> Cancelar trabajo
                            </Button>
                        )}
                    </div>
                )}
            </header>
            <div className="grid min-w-0 items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,0.85fr)]">
                <section
                    className="grid gap-4 rounded-xl border bg-card p-4 sm:p-5"
                    aria-labelledby="programacion-trabajo"
                >
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="programacion-trabajo" className="font-semibold">
                            Programación
                        </h2>
                        {permisos.programar && (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={(evento) =>
                                    abrir(
                                        { tipo: 'programar' },
                                        evento.currentTarget,
                                    )
                                }
                            >
                                <CalendarClock aria-hidden="true" /> Editar
                                programación
                            </Button>
                        )}
                    </div>
                    <dl className="grid gap-4 text-sm sm:grid-cols-2">
                        <div className="grid gap-1">
                            <dt className="text-muted-foreground">
                                Prioridad operativa
                            </dt>
                            <dd className="font-medium">
                                {trabajo.prioridad_operativa ?? '—'}
                            </dd>
                        </div>
                        {fechas.map(({ etiqueta, fecha }) => (
                            <div className="grid gap-1" key={etiqueta}>
                                <dt className="text-muted-foreground">
                                    {etiqueta}
                                </dt>
                                <dd className="font-medium">
                                    {fechaVisible(fecha)}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    {permisos.verInterno && trabajo.indicaciones_internas && (
                        <div className="grid gap-1 border-t pt-3 text-sm">
                            <h3 className="font-medium">
                                Indicaciones internas
                            </h3>
                            <p className="wrap-anywhere whitespace-pre-wrap text-muted-foreground">
                                {trabajo.indicaciones_internas}
                            </p>
                        </div>
                    )}
                </section>
                <section
                    className="grid gap-2 rounded-xl border bg-card p-4 sm:p-5"
                    aria-labelledby="responsables-trabajo"
                >
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="responsables-trabajo" className="font-semibold">
                            Responsables
                        </h2>
                        {permisos.asignar && (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={(evento) =>
                                    abrir(
                                        { tipo: 'asignar' },
                                        evento.currentTarget,
                                    )
                                }
                            >
                                <UserPlus aria-hidden="true" />{' '}
                                {trabajo.responsables.length
                                    ? 'Cambiar responsables'
                                    : 'Asignar responsables'}
                            </Button>
                        )}
                    </div>
                    <EquipoTrabajo trabajo={trabajo} />
                </section>
            </div>
            <section
                className="grid gap-2 rounded-xl border bg-card pt-4"
                aria-labelledby="informacion-original-trabajo"
            >
                <h2
                    id="informacion-original-trabajo"
                    className="px-4 font-semibold sm:px-5"
                >
                    Información original
                </h2>
                <TrabajoIniciativaLectura
                    catalogos={catalogos}
                    compacto
                    trabajo={trabajoFormulario(
                        catalogos,
                        trabajo.tipo_servicio_id,
                        trabajo.codigo,
                        trabajo,
                    )}
                    servicio={servicio}
                    detalle={trabajo}
                    descargaTrabajo={trabajo.codigo}
                />
            </section>
            {puedeVerEntregables && (
                <SeccionEntregables
                    trabajo={trabajo}
                    verInterno={permisos.verInterno}
                    {...datosEntregables}
                />
            )}
            <SeguimientoTrabajo trabajo={trabajo} permisos={permisos} />
            {dialogo?.tipo === 'asignar' && permisos.asignar && (
                <AsignarResponsablesDialog
                    trabajo={trabajo}
                    candidatos={candidatos}
                    {...cierre}
                />
            )}
            {dialogo?.tipo === 'programar' && permisos.programar && (
                <ProgramarTrabajoDialog
                    trabajo={trabajo}
                    prioridades={catalogos.prioridades}
                    {...cierre}
                />
            )}
            {dialogo?.tipo === 'ejecucion' && (
                <CambiarEjecucionDialog
                    trabajo={trabajo}
                    accion={dialogo.accion}
                    {...cierre}
                />
            )}
        </main>
    );
}
