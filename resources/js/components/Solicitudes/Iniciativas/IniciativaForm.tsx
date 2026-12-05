import { Head, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Check, Save } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { cn } from '@/lib/utils';
import { index, show, store, update } from '@/routes/iniciativas';
import { reenviar, show as mostrarSolicitud } from '@/routes/solicitudes';
import type {
    Catalogos,
    Errores,
    Formulario,
    IniciativaEditable,
    Origen,
    Persona,
} from '@/types/Solicitudes/iniciativa';
import type {
    RespuestasRevision,
    Revision,
} from '@/types/Solicitudes/revision';
import AvisoObservaciones from './AvisoObservaciones';
import DetallesYAdjuntos from './DetallesYAdjuntos';
import InformacionGeneral from './InformacionGeneral';
import ResumenIniciativa from './ResumenIniciativa';
import RespuestasObservaciones from './RespuestasObservaciones';
import SelectorServicios from './SelectorServicios';
import { fechaVisible } from './campos-iniciativa';
import { ContextoCorreccion } from './observaciones-contexto';
import {
    formularioInicial,
    pasoDeError,
    prepararEnvio,
    validarPaso,
} from './formulario-iniciativa';

const pasos = [
    'Información general',
    'Servicios comunicacionales',
    'Detalles y adjuntos',
    'Resumen y confirmación',
];
const aviso = 'Hay cambios sin guardar. ¿Quieres descartarlos?';

type Props = {
    catalogos: Catalogos;
    persona: Persona;
    origenInicial?: Origen;
    navegacionRegistro?: {
        titulo: string;
        destino?: string;
        listado: ReturnType<typeof index>;
    };
} & (
    | {
          envio: string;
          puedePlanificar: boolean;
          iniciativa?: never;
          correccion?: never;
      }
    | {
          iniciativa: IniciativaEditable;
          envio?: never;
          puedePlanificar?: never;
          correccion?: Revision;
      }
);

export default function IniciativaForm({
    catalogos,
    persona,
    envio,
    puedePlanificar,
    iniciativa,
    origenInicial,
    navegacionRegistro,
    correccion,
}: Props) {
    const form = useForm<Formulario>(
        formularioInicial(catalogos, iniciativa, origenInicial),
    );
    const [paso, setPaso] = useState(0);
    const [locales, setLocales] = useState<Errores>({});
    const [fallo, setFallo] = useState('');
    const [confirmarSalida, setConfirmarSalida] = useState(false);
    const [respuestas, setRespuestas] = useState<RespuestasRevision>({});
    const encabezado = useRef<HTMLHeadingElement>(null);
    const consecutivo = useRef(0);
    const enviando = useRef(false);
    const salir = useRef(false);
    const errores: Errores = { ...form.errors, ...locales };

    const titulo = correccion
        ? 'Corregir solicitud'
        : iniciativa
          ? iniciativa.origen === 'planificacion'
              ? 'Editar planificación'
              : 'Editar iniciativa'
          : (navegacionRegistro?.titulo ?? 'Registrar iniciativa');

    const destino = iniciativa
        ? correccion
            ? reenviar.url(iniciativa.codigo)
            : update.url(iniciativa.id)
        : (navegacionRegistro?.destino ?? store.url());
    const hayCambios = form.isDirty || Object.keys(respuestas).length > 0;

    useFlashToast();

    useEffect(() => {
        if (!hayCambios) {
            return;
        }

        const retirarListener = router.on('before', ({ detail: { visit } }) => {
            if (enviando.current) {
                return (
                    visit.method === 'post' && visit.url.pathname === destino
                );
            }
            if (salir.current) {
                return true;
            }
            return window.confirm(aviso);
        });
        function antesDeSalir(evento: BeforeUnloadEvent) {
            if (!salir.current) {
                evento.preventDefault();
                evento.returnValue = '';
            }
        }
        window.addEventListener('beforeunload', antesDeSalir);
        const navegacion =
            'navigation' in window && window.navigation instanceof EventTarget
                ? window.navigation
                : null;
        function antesDeVolver(evento: Event) {
            const visita = evento as Event & {
                navigationType: string;
                destination: { sameDocument: boolean };
            };
            if (
                visita.navigationType === 'traverse' &&
                visita.destination.sameDocument &&
                visita.cancelable &&
                !salir.current &&
                (enviando.current || !window.confirm(aviso))
            ) {
                visita.preventDefault();
            }
        }
        navegacion?.addEventListener('navigate', antesDeVolver);

        return () => {
            window.removeEventListener('beforeunload', antesDeSalir);
            navegacion?.removeEventListener('navigate', antesDeVolver);
            retirarListener();
        };
    }, [destino, hayCambios]);

    function clave() {
        consecutivo.current += 1;
        return 'nuevo-' + consecutivo.current;
    }

    function navegar(pasoNuevo: number) {
        setPaso(pasoNuevo);
        requestAnimationFrame(() => encabezado.current?.focus());
    }

    function avanzar() {
        const errores = validarPaso(paso, form.data, catalogos);
        setLocales(errores);
        if (Object.keys(errores).length === 0) {
            navegar(paso + 1);
            return;
        }

        requestAnimationFrame(() =>
            document
                .querySelector<HTMLElement>(
                    '[data-iniciativa-form] [aria-invalid="true"]',
                )
                ?.focus(),
        );
    }

    function descartar() {
        salir.current = true;
        router.visit(
            iniciativa
                ? correccion
                    ? mostrarSolicitud(iniciativa.codigo)
                    : show({ codigo: iniciativa.codigo })
                : (navegacionRegistro?.listado ?? index()),
        );
    }

    function guardar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        if (enviando.current || form.processing) {
            return;
        }
        if (paso < pasos.length - 1) {
            avanzar();
            return;
        }

        for (let anterior = 0; anterior < pasos.length - 1; anterior++) {
            const errores = validarPaso(anterior, form.data, catalogos);
            if (Object.keys(errores).length > 0) {
                setLocales(errores);
                navegar(anterior);
                return;
            }
        }

        if (correccion) {
            const pendientes = correccion.observaciones.filter(
                ({ id }) =>
                    !respuestas[id]?.atendida &&
                    !respuestas[id]?.respuesta.trim(),
            );
            if (pendientes.length > 0) {
                setLocales(
                    Object.fromEntries(
                        pendientes.map(({ id }) => [
                            'respuestas.' + id,
                            'Marca la observación como atendida o escribe una respuesta.',
                        ]),
                    ),
                );
                return;
            }
        }

        enviando.current = true;
        form.clearErrors();
        setFallo('');
        form.transform((datos) =>
            prepararEnvio(
                datos,
                catalogos,
                envio,
                iniciativa?.version,
                correccion ? respuestas : undefined,
            ),
        );
        form.post(destino, {
            forceFormData: true,
            onError: (errores) => {
                const pasosConError = Object.keys(errores).map(pasoDeError);
                if (pasosConError.length > 0) {
                    navegar(Math.min(...pasosConError));
                }
                setFallo('Revisa los campos marcados y vuelve a guardar.');
            },
            onSuccess: () => {
                form.resetAndClearErrors();
                salir.current = true;
            },
            onNetworkError: () => {
                setFallo(
                    'Se interrumpió la conexión. Puedes volver a intentar el envío.',
                );
                return false;
            },
            onHttpException: (respuesta) => {
                setFallo(
                    respuesta.status === 413
                        ? 'La carga supera el límite del servidor.'
                        : 'No se pudo guardar la iniciativa. Inténtalo de nuevo.',
                );
                return false;
            },
            onFinish: () => {
                enviando.current = false;
            },
        });
    }

    function cambiar(datos: Formulario) {
        form.setData(datos);
        setLocales({});
    }

    return (
        <main className="flex min-w-0 flex-col gap-5 p-4 sm:p-6">
            <Head title={titulo} />
            <header className="grid gap-1">
                <h1 className="text-2xl font-semibold tracking-tight">
                    {titulo}
                </h1>
                {iniciativa && (
                    <p className="text-sm text-muted-foreground">
                        {iniciativa.codigo} · {iniciativa.nombre_actividad}
                    </p>
                )}
            </header>
            {correccion && (
                <div className="grid gap-2 text-sm">
                    <p className="font-medium">
                        Cambios solicitados el {fechaVisible(correccion.fecha)}{' '}
                        · Ronda {correccion.ronda}
                    </p>
                    <AvisoObservaciones
                        observaciones={correccion.observaciones.filter(
                            (observacion) => observacion.tipo === 'general',
                        )}
                    />
                </div>
            )}
            <nav
                aria-label="Pasos del formulario"
                className="rounded-xl border bg-card p-3"
            >
                <ol className="grid grid-cols-2 gap-2 md:grid-cols-4">
                    {pasos.map((nombre, indice) => (
                        <li key={nombre}>
                            <button
                                type="button"
                                disabled={form.processing || indice > paso}
                                aria-current={
                                    indice === paso ? 'step' : undefined
                                }
                                className={cn(
                                    'flex h-full w-full items-center gap-2 rounded-md p-2 text-left text-sm disabled:cursor-default',
                                    indice === paso
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-muted-foreground enabled:hover:bg-accent',
                                )}
                                onClick={() => navegar(indice)}
                            >
                                <span
                                    className="grid size-6 shrink-0 place-items-center rounded-full border text-xs"
                                    aria-hidden="true"
                                >
                                    {indice < paso ? (
                                        <Check className="size-3.5" />
                                    ) : (
                                        indice + 1
                                    )}
                                </span>
                                {nombre}
                            </button>
                        </li>
                    ))}
                </ol>
            </nav>
            <form
                data-iniciativa-form
                onSubmit={guardar}
                noValidate
                className="min-w-0 rounded-xl border bg-card"
            >
                <section className="grid gap-5 p-4 sm:p-6">
                    <h2
                        tabIndex={-1}
                        ref={encabezado}
                        className="text-lg font-semibold outline-none"
                    >
                        {pasos[paso]}
                    </h2>
                    {fallo && (
                        <p
                            role="alert"
                            className="rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive"
                        >
                            {fallo}
                        </p>
                    )}
                    <InputError
                        message={
                            errores.version ?? errores.datos ?? errores.envio
                        }
                    />
                    <ContextoCorreccion.Provider
                        value={
                            correccion
                                ? {
                                      observaciones: correccion.observaciones,
                                      trabajos: form.data.trabajos,
                                  }
                                : null
                        }
                    >
                        <fieldset
                            disabled={form.processing}
                            className="grid min-w-0 gap-5"
                        >
                            {paso === 0 && (
                                <InformacionGeneral
                                    catalogos={catalogos}
                                    datos={form.data}
                                    actualizar={cambiar}
                                    errores={errores}
                                    seleccionOrigen={Boolean(puedePlanificar)}
                                    persona={persona}
                                />
                            )}
                            {paso === 1 && (
                                <SelectorServicios
                                    catalogos={catalogos}
                                    trabajos={form.data.trabajos}
                                    cambiar={(trabajos) =>
                                        cambiar({ ...form.data, trabajos })
                                    }
                                    clave={clave}
                                    errores={errores}
                                />
                            )}
                            {paso === 2 && (
                                <DetallesYAdjuntos
                                    catalogos={catalogos}
                                    datos={form.data}
                                    actualizar={cambiar}
                                    clave={clave}
                                    errores={errores}
                                    iniciativa={iniciativa?.id}
                                />
                            )}
                            {paso === 3 && (
                                <>
                                    <ResumenIniciativa
                                        formulario={form.data}
                                        catalogos={catalogos}
                                        persona={persona}
                                    />
                                    {correccion && (
                                        <RespuestasObservaciones
                                            observaciones={
                                                correccion.observaciones
                                            }
                                            respuestas={respuestas}
                                            actualizar={(nuevas) => {
                                                setRespuestas(nuevas);
                                                setLocales({});
                                            }}
                                            errores={errores}
                                            catalogos={catalogos}
                                        />
                                    )}
                                </>
                            )}
                        </fieldset>
                    </ContextoCorreccion.Provider>
                    {form.progress && (
                        <label className="grid gap-2 text-sm">
                            Carga de archivos · {form.progress.percentage ?? 0}%
                            <progress
                                className="w-full accent-primary"
                                max={100}
                                value={form.progress.percentage ?? 0}
                            />
                        </label>
                    )}
                </section>
                <footer className="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 sm:px-6">
                    <Button
                        type="button"
                        variant="ghost"
                        disabled={form.processing}
                        onClick={() =>
                            hayCambios ? setConfirmarSalida(true) : descartar()
                        }
                    >
                        Cancelar
                    </Button>
                    <div className="flex gap-2">
                        {paso > 0 && (
                            <Button
                                type="button"
                                variant="outline"
                                disabled={form.processing}
                                onClick={() => navegar(paso - 1)}
                            >
                                <ArrowLeft /> Anterior
                            </Button>
                        )}
                        <Button type="submit" disabled={form.processing}>
                            {paso === 3 ? (
                                <>
                                    <Save />{' '}
                                    {form.processing
                                        ? 'Guardando…'
                                        : correccion
                                          ? 'Reenviar solicitud'
                                          : 'Guardar'}
                                </>
                            ) : (
                                <>
                                    Siguiente <ArrowRight />
                                </>
                            )}
                        </Button>
                    </div>
                </footer>
            </form>
            <Dialog open={confirmarSalida} onOpenChange={setConfirmarSalida}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>¿Descartar los cambios?</DialogTitle>
                        <DialogDescription>
                            Se perderán los datos y los archivos seleccionados
                            en este formulario.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setConfirmarSalida(false)}
                        >
                            Continuar editando
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={descartar}
                        >
                            Descartar cambios
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </main>
    );
}
