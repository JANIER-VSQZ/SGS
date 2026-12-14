import { Link } from '@inertiajs/react';
import { Eye, Pencil, XCircle } from 'lucide-react';
import { PaginacionResultados } from '@/components/paginacion';
import { origenes } from '@/components/Solicitudes/opciones-trabajo';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import { edit, show } from '@/routes/iniciativas';
import type { PaginaConEnlaces } from '@/types/paginacion';
import type { IniciativaFila } from '@/types/Solicitudes/iniciativa';
import { EstadosTrabajo } from '../EstadosTrabajo';
import AvanceEjecucion from './AvanceEjecucion';

export default function TablaIniciativas({
    iniciativas,
    filtrado,
    soloPlanificaciones,
    onCancelar,
}: {
    iniciativas: PaginaConEnlaces<IniciativaFila>;
    filtrado: boolean;
    soloPlanificaciones: boolean;
    onCancelar: (iniciativa: IniciativaFila) => void;
}) {
    const nombre = soloPlanificaciones ? 'campañas' : 'iniciativas';
    const tipo = soloPlanificaciones ? 'campaña' : 'iniciativa';

    if (iniciativas.data.length === 0 && iniciativas.total === 0) {
        return (
            <p className="px-4 py-10 text-center text-sm text-muted-foreground">
                {filtrado
                    ? `No hay ${nombre} que coincidan con los filtros.`
                    : `Aún no hay ${nombre} registradas.`}
            </p>
        );
    }

    return (
        <>
            <div className="overflow-x-auto">
                <table className="w-full min-w-220 text-left text-sm">
                    <caption className="sr-only">
                        {soloPlanificaciones
                            ? 'Campañas de Comunicaciones'
                            : 'Iniciativas comunicacionales'}
                    </caption>
                    <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                        <tr>
                            {[
                                'Actividad',
                                soloPlanificaciones ? 'Efeméride' : 'Origen',
                                'Proyecto',
                                soloPlanificaciones
                                    ? 'Registrado por'
                                    : 'Solicitante o creador',
                                'Servicios y estados por trabajo',
                                'Avance de ejecución',
                                soloPlanificaciones
                                    ? 'Fecha de la campaña'
                                    : 'Registro',
                                'Acciones',
                            ].map((columna) => (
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
                        {iniciativas.data.map((iniciativa) => (
                            <tr
                                key={iniciativa.id}
                                className="align-top hover:bg-muted/25"
                            >
                                <th
                                    scope="row"
                                    className="max-w-64 px-4 py-3 text-left"
                                >
                                    <Link
                                        href={show({
                                            codigo: iniciativa.codigo,
                                        })}
                                        className="font-medium wrap-break-word hover:underline"
                                    >
                                        {iniciativa.nombre_actividad}
                                    </Link>
                                </th>
                                <td className="px-4 py-3">
                                    {soloPlanificaciones
                                        ? (iniciativa.efemeride ?? '—')
                                        : origenes.find(
                                              (origen) =>
                                                  origen.id ===
                                                  iniciativa.origen,
                                          )?.nombre}
                                </td>
                                <td className="px-4 py-3">
                                    {iniciativa.proyecto ?? '—'}
                                </td>
                                <td className="px-4 py-3">
                                    {iniciativa.persona ?? '—'}
                                </td>
                                <td className="min-w-48 px-4 py-3">
                                    {iniciativa.trabajos.length === 0 ? (
                                        '—'
                                    ) : (
                                        <ul className="grid gap-2">
                                            {iniciativa.trabajos.map(
                                                (trabajo) => (
                                                    <li
                                                        key={trabajo.id}
                                                        className="grid gap-1"
                                                    >
                                                        <span className="text-xs wrap-break-word">
                                                            {trabajo.servicio} ·{' '}
                                                            {trabajo.titulo}
                                                        </span>
                                                        <EstadosTrabajo
                                                            trabajo={trabajo}
                                                        />
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    )}
                                </td>
                                <td className="min-w-36 px-4 py-3">
                                    <AvanceEjecucion
                                        resumen={iniciativa.resumen_ejecucion}
                                    />
                                </td>
                                <td className="px-4 py-3">
                                    {fechaVisible(
                                        soloPlanificaciones
                                            ? iniciativa.fecha_ocurrencia
                                            : iniciativa.fecha_registro,
                                    )}
                                </td>
                                <td className="px-4 py-3">
                                    <div className="flex gap-0.5">
                                        <Button
                                            asChild
                                            variant="ghost"
                                            size="icon"
                                            aria-label={`Ver ${tipo}`}
                                            title={`Ver ${tipo}`}
                                        >
                                            <Link
                                                href={show({
                                                    codigo: iniciativa.codigo,
                                                })}
                                            >
                                                <Eye />
                                            </Link>
                                        </Button>
                                        {iniciativa.puede_editar && (
                                            <Button
                                                asChild
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Editar ${tipo}`}
                                                title={`Editar ${tipo}`}
                                            >
                                                <Link
                                                    href={edit(iniciativa.id)}
                                                >
                                                    <Pencil />
                                                </Link>
                                            </Button>
                                        )}
                                        {iniciativa.puede_cancelar && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`Cancelar ${tipo}`}
                                                title={`Cancelar ${tipo}`}
                                                onClick={() =>
                                                    onCancelar(iniciativa)
                                                }
                                            >
                                                <XCircle />
                                            </Button>
                                        )}
                                    </div>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <PaginacionResultados
                {...iniciativas}
                etiqueta="Paginación del catálogo"
            />
        </>
    );
}
