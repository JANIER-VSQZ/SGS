import { Head, Link, useForm } from '@inertiajs/react';
import AvanceEjecucion from '@/components/Solicitudes/Iniciativas/AvanceEjecucion';
import FiltroEstadoAprobacion from '@/components/Solicitudes/Iniciativas/FiltroEstadoAprobacion';
import { fechaVisible } from '@/components/Solicitudes/Iniciativas/campos-iniciativa';
import { EstadosTrabajo } from '@/components/Solicitudes/Iniciativas/EstadosTrabajo';
import { Button } from '@/components/ui/button';
import { create, index, show } from '@/routes/solicitudes';
import type { CatalogoPaginado } from '@/types/Solicitudes/Catalogos/catalogo';
import type { IniciativaFila } from '@/types/Solicitudes/iniciativa';

type SolicitudFila = Pick<
    IniciativaFila,
    | 'codigo'
    | 'nombre_actividad'
    | 'proyecto'
    | 'trabajos'
    | 'resumen_ejecucion'
> & { fecha_envio: string | null };

export default function Index({
    solicitudes,
    puedeCrear,
    estado,
}: {
    solicitudes: CatalogoPaginado<SolicitudFila>;
    puedeCrear: boolean;
    estado: string;
}) {
    const filtro = useForm({ estado_aprobacion: estado });
    return (
        <main className="grid gap-6 p-4 sm:p-6">
            <Head title="Mis solicitudes" />

            <header className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold">Mis solicitudes</h1>
                {puedeCrear && (
                    <Button asChild>
                        <Link href={create()}>Nueva solicitud</Link>
                    </Button>
                )}
            </header>
            <form
                className="flex flex-wrap items-end gap-2"
                onSubmit={(evento) => {
                    evento.preventDefault();
                    filtro.get(index.url(), { preserveScroll: true });
                }}
            >
                <FiltroEstadoAprobacion
                    estado={filtro.data.estado_aprobacion}
                    cambiar={(valor) =>
                        filtro.setData('estado_aprobacion', valor)
                    }
                    textoInicial="Todos los estados"
                />
                <Button
                    type="submit"
                    variant="outline"
                    disabled={filtro.processing}
                >
                    Filtrar
                </Button>
                {estado && (
                    <Button variant="ghost" asChild>
                        <Link href={index()}>Limpiar</Link>
                    </Button>
                )}
            </form>

            {solicitudes.total === 0 && (
                <p className="rounded-xl border bg-card p-5 text-muted-foreground">
                    {estado
                        ? 'Ninguna solicitud coincide con el filtro.'
                        : 'Todavía no has registrado solicitudes.'}
                </p>
            )}

            <ul className="grid gap-4">
                {solicitudes.data.map((solicitud) => (
                    <li
                        key={solicitud.codigo}
                        className="grid gap-4 rounded-xl border bg-card p-4"
                    >
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 className="font-semibold">
                                    {solicitud.nombre_actividad}
                                </h2>
                                <p className="text-sm wrap-anywhere text-muted-foreground">
                                    {fechaVisible(solicitud.fecha_envio)}
                                </p>
                                {solicitud.proyecto && (
                                    <p className="text-sm">
                                        {solicitud.proyecto}
                                    </p>
                                )}
                            </div>
                            <Button variant="outline" asChild>
                                <Link href={show(solicitud.codigo)}>
                                    Ver detalle
                                </Link>
                            </Button>
                        </div>
                        <div className="grid gap-2 border-t pt-3">
                            <h3 className="text-sm font-medium">
                                Avance de ejecución
                            </h3>
                            <AvanceEjecucion
                                resumen={solicitud.resumen_ejecucion}
                            />
                        </div>
                        <ul className="grid gap-2 border-t pt-3">
                            {solicitud.trabajos.map((trabajo) => (
                                <li
                                    key={trabajo.id}
                                    className="flex flex-wrap items-center justify-between gap-2"
                                >
                                    <p className="text-sm">
                                        {trabajo.servicio} · {trabajo.titulo}
                                    </p>
                                    <EstadosTrabajo trabajo={trabajo} />
                                </li>
                            ))}
                        </ul>
                    </li>
                ))}
            </ul>
            {(solicitudes.prev_page_url || solicitudes.next_page_url) && (
                <nav
                    aria-label="Paginación de solicitudes"
                    className="flex flex-wrap gap-3"
                >
                    {solicitudes.prev_page_url && (
                        <Button variant="outline" asChild>
                            <Link href={solicitudes.prev_page_url}>
                                Anterior
                            </Link>
                        </Button>
                    )}
                    {solicitudes.next_page_url && (
                        <Button variant="outline" asChild>
                            <Link href={solicitudes.next_page_url}>
                                Siguiente
                            </Link>
                        </Button>
                    )}
                </nav>
            )}
        </main>
    );
}

Index.layout = { breadcrumbs: [{ title: 'Mis Solicitudes', href: index() }] };
