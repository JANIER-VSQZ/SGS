import { useForm } from '@inertiajs/react';
import { ChevronRight, MessageSquarePlus } from 'lucide-react';
import type { FormEvent } from 'react';
import { CampoEditable } from '@/components/Solicitudes/Iniciativas/Campos';
import { fechaVisible } from '@/components/Solicitudes/Iniciativas/campos-iniciativa';
import EventosIniciativa from '@/components/Solicitudes/Iniciativas/EventosIniciativa';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { store } from '@/routes/trabajos/observaciones';
import type {
    AsignacionTrabajo,
    PermisosTrabajo,
    TrabajoGestion,
} from '@/types/Solicitudes/trabajo';

export function EquipoTrabajo({ trabajo }: { trabajo: TrabajoGestion }) {
    const activas = trabajo.asignaciones
        .filter(({ fecha_desasignacion }) => fecha_desasignacion === null)
        .sort(
            (primera, segunda) =>
                Number(segunda.principal) - Number(primera.principal),
        );
    const anteriores = trabajo.asignaciones.filter(
        ({ fecha_desasignacion }) => fecha_desasignacion !== null,
    );

    return (
        <div className="grid gap-3">
            {activas.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    Sin responsables asignados.
                </p>
            ) : (
                <ul className="divide-y">
                    {activas.map((asignacion) => (
                        <RegistroAsignacion
                            key={asignacion.id}
                            asignacion={asignacion}
                        />
                    ))}
                </ul>
            )}
            {anteriores.length > 0 && (
                <details className="group rounded-lg border bg-card">
                    <summary className="flex min-h-10 cursor-pointer list-none items-center gap-2 rounded-sm px-3 text-sm font-medium hover:bg-muted/50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-ring [&::-webkit-details-marker]:hidden">
                        <ChevronRight
                            aria-hidden="true"
                            className="size-4 shrink-0 text-muted-foreground group-open:rotate-90"
                        />
                        Asignaciones anteriores
                        <span className="text-xs font-normal text-muted-foreground">
                            ({anteriores.length})
                        </span>
                    </summary>
                    <ul className="divide-y border-t px-3">
                        {anteriores.map((asignacion) => (
                            <RegistroAsignacion
                                key={asignacion.id}
                                asignacion={asignacion}
                            />
                        ))}
                    </ul>
                </details>
            )}
        </div>
    );
}

function RegistroAsignacion({ asignacion }: { asignacion: AsignacionTrabajo }) {
    return (
        <li className="grid gap-1 py-2 text-sm">
            <div className="flex flex-wrap items-center gap-2">
                <span className="font-medium wrap-anywhere">
                    {asignacion.nombre}
                </span>
                {asignacion.principal && (
                    <Badge variant="secondary">Principal</Badge>
                )}
            </div>
            <p className="text-xs text-muted-foreground">
                Asignado por {asignacion.asignado_por} ·{' '}
                {fechaVisible(asignacion.fecha_asignacion)}
            </p>
            {asignacion.fecha_desasignacion && (
                <p className="text-xs text-muted-foreground">
                    Retirado
                    {asignacion.desasignado_por &&
                        ` por ${asignacion.desasignado_por}`}{' '}
                    · {fechaVisible(asignacion.fecha_desasignacion)}
                </p>
            )}
            {asignacion.motivo_desasignacion && (
                <p className="wrap-anywhere whitespace-pre-wrap">
                    {asignacion.motivo_desasignacion}
                </p>
            )}
        </li>
    );
}

export function SeguimientoTrabajo({
    trabajo,
    permisos,
}: {
    trabajo: TrabajoGestion;
    permisos: PermisosTrabajo;
}) {
    return (
        <>
            <section
                className="grid gap-3 rounded-xl border bg-card p-4 sm:p-5"
                aria-labelledby="historial-trabajo"
            >
                <h2 id="historial-trabajo" className="font-semibold">
                    Historial
                </h2>
                {trabajo.historial.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        Todavía no hay cambios registrados.
                    </p>
                ) : (
                    <EventosIniciativa
                        titulo="Cambios registrados"
                        eventos={trabajo.historial}
                    />
                )}
            </section>
            {permisos.verInterno && (
                <section
                    className="grid gap-3 rounded-xl border bg-card p-4 sm:p-5"
                    aria-labelledby="observaciones-trabajo"
                >
                    <h2 id="observaciones-trabajo" className="font-semibold">
                        Observaciones internas
                    </h2>
                    {permisos.ejecutar && (
                        <FormularioObservacion codigo={trabajo.codigo} />
                    )}
                    {trabajo.observaciones.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Sin observaciones registradas.
                        </p>
                    ) : (
                        <EventosIniciativa
                            titulo="Observaciones registradas"
                            eventos={trabajo.observaciones}
                        />
                    )}
                </section>
            )}
        </>
    );
}

function FormularioObservacion({ codigo }: { codigo: string }) {
    const form = useForm({ comentario: '' });

    function enviar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        if (!form.processing && form.data.comentario.trim()) {
            form.post(store.url(codigo), {
                preserveScroll: true,
                onSuccess: () => form.reset(),
            });
        }
    }

    return (
        <form className="grid gap-3" onSubmit={enviar}>
            <fieldset disabled={form.processing}>
                <CampoEditable
                    campo={{
                        nombre: 'comentario',
                        etiqueta: 'Nueva observación',
                        tipo: 'parrafo',
                        max: 10000,
                    }}
                    valor={form.data.comentario}
                    error={form.errors.comentario}
                    onChange={(valor) =>
                        form.setData('comentario', String(valor ?? ''))
                    }
                />
            </fieldset>
            <Button
                type="submit"
                size="sm"
                variant="outline"
                className="justify-self-start"
                disabled={form.processing || !form.data.comentario.trim()}
            >
                <MessageSquarePlus aria-hidden="true" />{' '}
                {form.processing ? 'Registrando…' : 'Registrar observación'}
            </Button>
        </form>
    );
}
