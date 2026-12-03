import { Link } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type {
    Efemeride,
    EfemeridesPaginadas,
    PermisosEfemeride,
} from '@/types/Solicitudes/Catalogos/efemeride';

interface Props {
    efemerides: EfemeridesPaginadas;
    permisos: PermisosEfemeride;
    onAccion: (
        tipo: 'editar' | 'estado',
        efemeride: Efemeride,
        boton: HTMLButtonElement,
    ) => void;
}

export default function EfemerideTable({
    efemerides,
    permisos,
    onAccion,
}: Props) {
    const mostrarAcciones = permisos.editar || permisos.cambiarEstado;

    return (
        <>
            <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                    <caption className="sr-only">
                        Efemérides registradas
                    </caption>
                    <thead className="border-b bg-muted/50 text-muted-foreground">
                        <tr>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Nombre
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Fecha
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Proyecto
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Recurrencia
                            </th>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Estado
                            </th>
                            {mostrarAcciones && (
                                <th
                                    scope="col"
                                    className="w-px px-4 py-3 text-right font-medium"
                                >
                                    Acciones
                                </th>
                            )}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {efemerides.data.map((efemeride) => (
                            <tr key={efemeride.id}>
                                <th
                                    scope="row"
                                    className="min-w-36 px-4 py-3 font-medium wrap-anywhere"
                                >
                                    {efemeride.nombre}
                                    {efemeride.descripcion && (
                                        <p className="mt-1 font-normal whitespace-pre-line text-muted-foreground">
                                            {efemeride.descripcion}
                                        </p>
                                    )}
                                </th>
                                <td className="px-4 py-3 tabular-nums">
                                    <time dateTime={efemeride.fecha}>
                                        {efemeride.fecha
                                            .split('-')
                                            .reverse()
                                            .join('/')}
                                    </time>
                                </td>
                                <td className="min-w-28 px-4 py-3 wrap-anywhere">
                                    {efemeride.proyecto?.nombre ??
                                        'Institucional'}
                                </td>
                                <td className="px-4 py-3">
                                    {efemeride.es_recurrente
                                        ? 'Anual'
                                        : 'Única'}
                                </td>
                                <td className="px-4 py-3">
                                    <Badge
                                        variant={
                                            efemeride.activo
                                                ? 'secondary'
                                                : 'outline'
                                        }
                                    >
                                        {efemeride.activo
                                            ? 'Activa'
                                            : 'Inactiva'}
                                    </Badge>
                                </td>
                                {mostrarAcciones && (
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-1">
                                            {permisos.editar && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    aria-label={`Editar ${efemeride.nombre}`}
                                                    onClick={(event) =>
                                                        onAccion(
                                                            'editar',
                                                            efemeride,
                                                            event.currentTarget,
                                                        )
                                                    }
                                                >
                                                    Editar
                                                </Button>
                                            )}
                                            {permisos.cambiarEstado && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    aria-label={`${efemeride.activo ? 'Desactivar' : 'Activar'} ${efemeride.nombre}`}
                                                    onClick={(event) =>
                                                        onAccion(
                                                            'estado',
                                                            efemeride,
                                                            event.currentTarget,
                                                        )
                                                    }
                                                >
                                                    {efemeride.activo
                                                        ? 'Desactivar'
                                                        : 'Activar'}
                                                </Button>
                                            )}
                                        </div>
                                    </td>
                                )}
                            </tr>
                        ))}
                        {efemerides.data.length === 0 && (
                            <tr>
                                <td
                                    colSpan={mostrarAcciones ? 6 : 5}
                                    className="px-4 py-12 text-center text-muted-foreground"
                                >
                                    No se encontraron efemérides.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>

            {(efemerides.prev_page_url || efemerides.next_page_url) && (
                <nav
                    aria-label="Paginación de efemérides"
                    className="flex flex-wrap items-center justify-end gap-3 border-t p-4"
                >
                    {efemerides.prev_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link
                                href={efemerides.prev_page_url}
                                preserveScroll
                            >
                                Anterior
                            </Link>
                        </Button>
                    )}
                    <span className="text-sm" aria-current="page">
                        Página {efemerides.current_page} de{' '}
                        {efemerides.last_page}
                    </span>
                    {efemerides.next_page_url && (
                        <Button variant="outline" size="sm" asChild>
                            <Link
                                href={efemerides.next_page_url}
                                preserveScroll
                            >
                                Siguiente
                            </Link>
                        </Button>
                    )}
                </nav>
            )}
        </>
    );
}
