import { Head, setLayoutProps } from '@inertiajs/react';
import { AlertCircle } from 'lucide-react';
import { useEffect, useState } from 'react';
import DetalleEventoCalendario from '@/components/Solicitudes/Calendario/DetalleEventoCalendario';
import FiltrosCalendario from '@/components/Solicitudes/Calendario/FiltrosCalendario';
import VistaCalendario from '@/components/Solicitudes/Calendario/VistaCalendario';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useDialogoConFoco } from '@/hooks/use-dialogo-con-foco';
import { eventos as rutaEventos, index } from '@/routes/calendario';
import type {
    EventoCalendario,
    FiltrosCalendario as Filtros,
    RangoCalendario,
    RespuestaCalendario,
} from '@/types/Solicitudes/calendario';

type Consulta = {
    rango: RangoCalendario | null;
    filtros: Filtros;
    version: number;
};

type Resultado = { version: number } & (
    | { datos: RespuestaCalendario }
    | { mensaje: string }
);

const titulo = 'Calendario de actividades';
const sinEventos: EventoCalendario[] = [];
const sinOpciones: RespuestaCalendario['opciones'] = {
    proyectos: [],
    responsables: [],
};
const errores: Record<number, string> = {
    401: 'Inicia sesión nuevamente para consultar el calendario.',
    403: 'Tu cuenta no tiene acceso a las actividades del calendario.',
    419: 'Tu sesión expiró. Inicia sesión nuevamente.',
    422: 'Verifica el período y los filtros seleccionados.',
};

async function cargarEventos(url: string, signal: AbortSignal) {
    const respuesta = await fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
        signal,
    }).catch(() => {
        throw new Error('No se pudo conectar con el calendario.');
    });

    if (!respuesta.ok) {
        throw new Error(
            errores[respuesta.status] ??
                'No se pudieron cargar las actividades.',
        );
    }

    if (!respuesta.headers.get('Content-Type')?.includes('application/json')) {
        throw new Error('La consulta no recibió los datos del calendario.');
    }

    const datos = (await respuesta
        .json()
        .catch(() => null)) as RespuestaCalendario | null;

    if (
        !datos ||
        !Array.isArray(datos.eventos) ||
        !Array.isArray(datos.opciones?.proyectos) ||
        !Array.isArray(datos.opciones?.responsables)
    ) {
        throw new Error('La consulta recibió datos de calendario incompletos.');
    }

    return datos;
}

export default function Index() {
    const [consulta, setConsulta] = useState<Consulta>({
        rango: null,
        filtros: {},
        version: 0,
    });
    const [resultado, setResultado] = useState<Resultado | null>(null);
    const { dialogo, encabezado, abrir, cerrar, devolverFoco } =
        useDialogoConFoco<EventoCalendario>();
    const { rango, filtros, version } = consulta;
    const url = rango
        ? rutaEventos.url({ query: { ...rango, ...filtros } })
        : null;

    setLayoutProps({ breadcrumbs: [{ title: titulo, href: index() }] });

    useEffect(() => {
        if (!url) {
            return;
        }

        const controller = new AbortController();

        void cargarEventos(url, controller.signal)
            .then((datos) => {
                if (!controller.signal.aborted) {
                    setResultado({ version, datos });
                }
            })
            .catch((error: unknown) => {
                if (!controller.signal.aborted) {
                    setResultado({
                        version,
                        mensaje:
                            error instanceof Error
                                ? error.message
                                : 'No se pudieron cargar las actividades.',
                    });
                }
            });

        return () => controller.abort();
    }, [url, version]);

    const vigente = resultado?.version === version ? resultado : null;
    const datos = vigente && 'datos' in vigente ? vigente.datos : null;
    const error = vigente && 'mensaje' in vigente ? vigente.mensaje : null;
    const opciones =
        !error && resultado && 'datos' in resultado
            ? resultado.datos.opciones
            : sinOpciones;

    function cambiarPeriodo(nuevoRango: RangoCalendario) {
        setConsulta((actual) =>
            actual.rango?.inicio === nuevoRango.inicio &&
            actual.rango.fin === nuevoRango.fin
                ? actual
                : { ...actual, rango: nuevoRango, version: actual.version + 1 },
        );
    }

    function aplicarFiltros(nuevosFiltros: Filtros) {
        setConsulta((actual) => ({
            ...actual,
            filtros: nuevosFiltros,
            version: actual.version + 1,
        }));
    }

    function reintentar() {
        setConsulta((actual) => ({ ...actual, version: actual.version + 1 }));
    }

    return (
        <main className="flex min-w-0 flex-col gap-5 p-4 sm:p-6">
            <Head title={titulo} />
            <h1
                ref={encabezado}
                tabIndex={-1}
                className="text-2xl font-semibold tracking-tight"
            >
                {titulo}
            </h1>
            <FiltrosCalendario
                opciones={opciones}
                aplicarFiltros={aplicarFiltros}
            />
            <section
                aria-label="Agenda de actividades"
                className="grid min-w-0 gap-3 rounded-xl border bg-card p-3 sm:p-4"
            >
                <div className="min-h-5">
                    {!vigente && (
                        <p
                            role="status"
                            className="flex items-center gap-2 text-sm text-muted-foreground"
                        >
                            <Spinner aria-hidden="true" />
                            Cargando actividades…
                        </p>
                    )}
                    {error && (
                        <Alert variant="destructive">
                            <AlertCircle aria-hidden="true" />
                            <AlertTitle>
                                Error al cargar el calendario
                            </AlertTitle>
                            <AlertDescription>
                                <p>{error}</p>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={reintentar}
                                >
                                    Reintentar
                                </Button>
                            </AlertDescription>
                        </Alert>
                    )}
                    {datos?.eventos.length === 0 && (
                        <p
                            role="status"
                            className="text-sm text-muted-foreground"
                        >
                            {Object.keys(filtros).length > 0
                                ? 'No hay actividades con estos filtros en el período.'
                                : 'No hay actividades para este período.'}
                        </p>
                    )}
                </div>
                <VistaCalendario
                    eventos={datos?.eventos ?? sinEventos}
                    cambiarPeriodo={cambiarPeriodo}
                    seleccionarEvento={abrir}
                />
            </section>
            <DetalleEventoCalendario
                evento={dialogo}
                cerrar={cerrar}
                devolverFoco={devolverFoco}
            />
        </main>
    );
}
