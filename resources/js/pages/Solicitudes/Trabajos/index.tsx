import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { ChevronRight, ClipboardList } from 'lucide-react';
import CatalogoPagination from '@/components/Solicitudes/Catalogos/CatalogoPagination';
import {
    fechaVisible,
    origenes,
} from '@/components/Solicitudes/Iniciativas/campos-iniciativa';
import { EstadoEjecucion } from '@/components/Solicitudes/Iniciativas/EstadosTrabajo';
import AlertaPlazo from '@/components/Solicitudes/Trabajos/AlertaPlazo';
import FiltrosTrabajos from '@/components/Solicitudes/Trabajos/FiltrosTrabajos';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { index, mis, show } from '@/routes/trabajos';
import type { TrabajosListadoProps } from '@/types/Solicitudes/trabajo';

export default function Index({
    trabajos,
    puedeVerMisTrabajos,
    ...opciones
}: TrabajosListadoProps) {
    const { misTrabajos, filtros } = opciones;
    const titulo = misTrabajos ? 'Mis trabajos' : 'Trabajos';
    const columnas = [
        'Trabajo',
        'Iniciativa',
        'Responsables',
        'Ejecución',
        'Prioridad operativa',
        'Fecha límite',
        'Acciones',
    ];
    setLayoutProps({
        breadcrumbs: [{ title: titulo, href: misTrabajos ? mis() : index() }],
    });

    return (
        <main className="flex min-w-0 flex-col gap-5 p-4 sm:p-6">
            <Head title={titulo} />
            <h1 className="text-2xl font-semibold tracking-tight">{titulo}</h1>
            {puedeVerMisTrabajos && (
                <nav
                    aria-label="Vistas de trabajos"
                    className="flex gap-5 border-b"
                >
                    {[
                        {
                            titulo: 'Listado de trabajos',
                            href: index(),
                            actual: !misTrabajos,
                        },
                        {
                            titulo: 'Mis trabajos',
                            href: mis(),
                            actual: misTrabajos,
                        },
                    ].map(({ titulo, href, actual }) => (
                        <Link
                            key={titulo}
                            href={href}
                            aria-current={actual ? 'page' : undefined}
                            className={cn(
                                'border-b-2 px-1 py-2.5 text-sm font-medium hover:text-foreground',
                                actual
                                    ? 'border-primary text-foreground'
                                    : 'border-transparent text-muted-foreground',
                            )}
                        >
                            {titulo}
                        </Link>
                    ))}
                </nav>
            )}
            <section
                aria-label={titulo}
                className="min-w-0 rounded-xl border bg-card"
            >
                <FiltrosTrabajos
                    key={JSON.stringify([misTrabajos, filtros])}
                    {...opciones}
                />
                {trabajos.data.length === 0 ? (
                    <div className="grid justify-items-center gap-2 px-4 py-12 text-center">
                        <ClipboardList
                            aria-hidden="true"
                            className="size-7 text-muted-foreground"
                        />
                        <p className="text-sm font-medium">
                            {Object.values(filtros).some(Boolean)
                                ? 'No hay trabajos que coincidan con los filtros.'
                                : misTrabajos
                                  ? 'No tienes trabajos asignados.'
                                  : 'No hay trabajos para mostrar.'}
                        </p>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <caption className="sr-only">{titulo}</caption>
                            <thead className="bg-muted/40 text-muted-foreground">
                                <tr>
                                    {columnas.map((columna) => (
                                        <th
                                            key={columna}
                                            scope="col"
                                            className="px-4 py-3 font-medium"
                                        >
                                            {columna}
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {trabajos.data.map((trabajo) => {
                                    const detalle = show(trabajo.codigo, {
                                        query: misTrabajos
                                            ? { desde: 'mis' }
                                            : {},
                                    });
                                    return (
                                        <tr
                                            key={trabajo.id}
                                            className="align-top hover:bg-muted/25"
                                        >
                                            <th
                                                scope="row"
                                                className="min-w-48 px-4 py-3 text-left font-normal"
                                            >
                                                <Link
                                                    href={detalle}
                                                    className="font-medium wrap-anywhere hover:underline"
                                                >
                                                    {trabajo.titulo}
                                                </Link>
                                                <p className="text-xs text-muted-foreground">
                                                    {trabajo.codigo} ·{' '}
                                                    {trabajo.servicio}
                                                </p>
                                            </th>
                                            <td className="min-w-44 px-4 py-3 wrap-anywhere">
                                                {trabajo.iniciativa.titulo}
                                                <p className="text-xs text-muted-foreground">
                                                    {trabajo.iniciativa.codigo}{' '}
                                                    ·{' '}
                                                    {
                                                        origenes.find(
                                                            ({ id }) =>
                                                                id ===
                                                                trabajo
                                                                    .iniciativa
                                                                    .origen,
                                                        )?.nombre
                                                    }
                                                </p>
                                            </td>
                                            <td className="min-w-36 px-4 py-3">
                                                {trabajo.responsables.length ? (
                                                    <ul className="grid gap-1">
                                                        {trabajo.responsables.map(
                                                            (responsable) => (
                                                                <li
                                                                    key={
                                                                        responsable.usuario_id
                                                                    }
                                                                    className="wrap-anywhere"
                                                                >
                                                                    {
                                                                        responsable.nombre
                                                                    }
                                                                    {responsable.principal && (
                                                                        <span className="block text-xs text-muted-foreground">
                                                                            Principal
                                                                        </span>
                                                                    )}
                                                                </li>
                                                            ),
                                                        )}
                                                    </ul>
                                                ) : (
                                                    <Badge variant="secondary">
                                                        Sin asignar
                                                    </Badge>
                                                )}
                                            </td>
                                            <td className="px-4 py-3">
                                                <EstadoEjecucion
                                                    estado={
                                                        trabajo.estado_ejecucion
                                                    }
                                                />
                                            </td>
                                            <td className="px-4 py-3">
                                                {trabajo.prioridad_operativa ??
                                                    '—'}
                                            </td>
                                            <td className="min-w-32 px-4 py-3">
                                                <div className="flex flex-col items-start gap-1">
                                                    {fechaVisible(
                                                        trabajo.fecha_entrega_acordada,
                                                    )}
                                                    <AlertaPlazo {...trabajo} />
                                                </div>
                                            </td>
                                            <td className="px-4 py-3">
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={detalle}
                                                        aria-label={`Ver ${trabajo.codigo}`}
                                                    >
                                                        Ver detalle{' '}
                                                        <ChevronRight aria-hidden="true" />
                                                    </Link>
                                                </Button>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}
                <CatalogoPagination
                    {...trabajos}
                    etiqueta="Paginación de trabajos"
                />
            </section>
        </main>
    );
}
