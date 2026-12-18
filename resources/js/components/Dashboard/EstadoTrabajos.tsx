import { ejecuciones } from '@/components/Solicitudes/opciones-trabajo';
import { fechaVisible } from '@/lib/formato';
import type {
    CodigoEstadoEjecucion,
    EstadoTrabajosDashboard,
} from '@/types/dashboard';

const colores = {
    sin_iniciar: 'var(--chart-5)',
    en_curso: 'var(--chart-3)',
    en_pausa: 'var(--chart-2)',
    terminado: 'var(--chart-1)',
    cancelado: 'var(--chart-4)',
} satisfies Record<CodigoEstadoEjecucion, string>;

export default function EstadosTrabajosDashboard({
    estadisticas,
}: {
    estadisticas: EstadoTrabajosDashboard;
}) {
    const { periodo, distribucion, total } = estadisticas;
    const formatoPeriodo: Intl.DateTimeFormatOptions = {
        dateStyle: 'medium',
        timeZone: 'UTC',
    };

    const ultimoDia = new Date(`${periodo.fin_exclusivo}T00:00:00Z`);
    ultimoDia.setUTCDate(ultimoDia.getUTCDate() - 1);

    const filas = (Object.keys(colores) as CodigoEstadoEjecucion[]).map(
        (estado) => ({
            estado,
            nombre:
                ejecuciones.find(({ id }) => id === estado)?.nombre ?? estado,
            cantidad: distribucion[estado],
            color: colores[estado],
        }),
    );

    let acumulado = 0;

    const segmentos = filas.flatMap(({ cantidad, color }) => {
        if (cantidad === 0) {
            return [];
        }

        const inicio = (acumulado / total) * 100;
        acumulado += cantidad;
        const fin = (acumulado / total) * 100;

        return [`${color} ${inicio}% ${fin}%`];
    });

    return (
        <section
            aria-labelledby="titulo-estado-trabajos"
            className="grid min-w-0 gap-3 rounded-xl border bg-card p-4 text-card-foreground"
        >
            <header className="space-y-1">
                <h2
                    id="titulo-estado-trabajos"
                    className="text-lg font-semibold"
                >
                    Estado de los trabajos
                </h2>
                <p className="text-sm text-muted-foreground">
                    Creados del {fechaVisible(periodo.inicio, formatoPeriodo)}
                    {' al '}
                    {fechaVisible(ultimoDia.toISOString(), formatoPeriodo)}
                </p>
            </header>
            {total === 0 ? (
                <p>No hay trabajos visibles en este periodo</p>
            ) : (
                <figure className="grid gap-3">
                    <figcaption className="sr-only">
                        {total} trabajos en total
                    </figcaption>
                    <div
                        aria-hidden="true"
                        className="mx-auto grid size-32 place-items-center rounded-full"
                        style={{
                            backgroundImage: `conic-gradient(${segmentos.join(', ')})`,
                        }}
                    >
                        <div className="grid size-24 place-content-center rounded-full bg-card text-center">
                            <span className="text-2xl font-semibold tabular-nums">
                                {total}
                            </span>
                            <span className="text-xs text-muted-foreground">
                                Total
                            </span>
                        </div>
                    </div>
                    <dl className="grid gap-2 text-sm">
                        {filas.map(({ estado, nombre, cantidad, color }) => (
                            <div
                                key={estado}
                                className="flex items-center justify-between gap-2"
                            >
                                <dt className="flex items-center gap-2">
                                    <span
                                        aria-hidden="true"
                                        className="size-2.5 rounded-full"
                                        style={{ background: color }}
                                    />
                                    {nombre}
                                </dt>
                                <dd className="font-medium tabular-nums">
                                    {cantidad}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </figure>
            )}
        </section>
    );
}
