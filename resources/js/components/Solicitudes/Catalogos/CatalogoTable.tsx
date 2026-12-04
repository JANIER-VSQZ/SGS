import CatalogoPagination from '@/components/Solicitudes/Catalogos/CatalogoPagination';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { etiquetaRegistro } from '@/types/Solicitudes/Catalogos/catalogo';
import type {
    CatalogoPaginado,
    ColumnaCatalogo,
    PermisosCatalogo,
    RegistroCatalogo,
} from '@/types/Solicitudes/Catalogos/catalogo';

interface Props<T> {
    titulo: string;
    registros: CatalogoPaginado<T>;
    columnas: ColumnaCatalogo<T>[];
    permisos: PermisosCatalogo;
    onAccion: (
        tipo: 'editar' | 'estado',
        registro: T,
        boton: HTMLButtonElement,
    ) => void;
}

export default function CatalogoTable<T extends RegistroCatalogo>({
    titulo,
    registros,
    columnas,
    permisos,
    onAccion,
}: Props<T>) {
    const muestraAcciones = permisos.editar || permisos.cambiarEstado;

    return (
        <>
            <div className="overflow-x-auto">
                <table className="w-full text-left text-sm">
                    <caption className="sr-only">{titulo}</caption>
                    <thead className="bg-muted/40 text-muted-foreground">
                        <tr>
                            <th scope="col" className="px-4 py-3 font-medium">
                                Nombre
                            </th>
                            {columnas.map((columna) => (
                                <th
                                    scope="col"
                                    className="px-4 py-3 font-medium"
                                    key={columna.titulo}
                                >
                                    {columna.titulo}
                                </th>
                            ))}
                            <th scope="col" className="px-4 py-3 font-medium">
                                Estado
                            </th>
                            {muestraAcciones && (
                                <th
                                    scope="col"
                                    className="px-4 py-3 text-right font-medium"
                                >
                                    Acciones
                                </th>
                            )}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {registros.data.length === 0 && (
                            <tr>
                                <td
                                    colSpan={
                                        columnas.length +
                                        2 +
                                        Number(muestraAcciones)
                                    }
                                    className="p-8 text-center text-muted-foreground"
                                >
                                    No se encontraron registros.
                                </td>
                            </tr>
                        )}
                        {registros.data.map((registro) => (
                            <tr key={registro.id} className="border-t">
                                <th
                                    scope="row"
                                    className="min-w-40 px-4 py-3 font-medium wrap-anywhere"
                                >
                                    {etiquetaRegistro(registro)}
                                </th>
                                {columnas.map((columna) => (
                                    <td
                                        className="max-w-80 px-4 py-3 wrap-anywhere"
                                        key={columna.titulo}
                                    >
                                        {columna.contenido(registro) ?? '—'}
                                    </td>
                                ))}
                                <td className="px-4 py-3">
                                    <Badge
                                        variant={
                                            registro.activo
                                                ? 'secondary'
                                                : 'outline'
                                        }
                                    >
                                        {registro.activo
                                            ? 'Activo'
                                            : 'Inactivo'}
                                    </Badge>
                                </td>
                                {muestraAcciones && (
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-5">
                                            {permisos.editar && (
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    aria-label={`Editar ${etiquetaRegistro(registro)}`}
                                                    onClick={(event) =>
                                                        onAccion(
                                                            'editar',
                                                            registro,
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
                                                    variant="ghost"
                                                    aria-label={`${registro.activo ? 'Desactivar' : 'Activar'} ${etiquetaRegistro(registro)}`}
                                                    onClick={(event) =>
                                                        onAccion(
                                                            'estado',
                                                            registro,
                                                            event.currentTarget,
                                                        )
                                                    }
                                                >
                                                    Desactivar
                                                </Button>
                                            )}
                                        </div>
                                    </td>
                                )}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <CatalogoPagination {...registros} />
        </>
    );
}
