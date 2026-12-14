import { Head, Link, setLayoutProps, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { PaginacionResultados } from '@/components/paginacion';
import { EstadoAprobacion } from '@/components/Solicitudes/EstadosTrabajo';
import FiltroEstadoAprobacion from '@/components/Solicitudes/FiltroEstadoAprobacion';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { fechaVisible } from '@/lib/formato';
import { todas } from '@/routes/solicitudes';
import { index, show } from '@/routes/solicitudes/aprobaciones';
import type { PaginaConEnlaces } from '@/types/paginacion';

type SolicitudFila = {
    id: number;
    codigo: string;
    nombre_actividad: string;
    solicitante: string | null;
    proyecto: string | null;
    fecha_envio: string | null;
    fecha_reenvio: string | null;
    trabajos_evaluables: number;
    puede_decidir: boolean;
    estados: string[];
};

const titulo = 'Aprobación de solicitudes';

export default function Index({
    solicitudes,
    buscar,
    estado,
}: {
    solicitudes: PaginaConEnlaces<SolicitudFila>;
    buscar: string;
    estado: string;
}) {
    const form = useForm({ buscar, estado_aprobacion: estado });
    setLayoutProps({ breadcrumbs: [{ title: titulo, href: index() }] });

    function filtrar(evento: FormEvent<HTMLFormElement>) {
        evento.preventDefault();
        form.get(index.url(), { preserveScroll: true });
    }

    return (
        <main className="flex min-w-0 flex-col gap-5 p-4 sm:p-6">
            <Head title={titulo} />
            <header className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold tracking-tight">
                    {titulo}
                </h1>
                <Button asChild variant="outline">
                    <Link href={todas()}>Todas las solicitudes</Link>
                </Button>
            </header>

            <section
                className="min-w-0 rounded-xl border bg-card"
                aria-label="Solicitudes por revisar"
            >
                <form onSubmit={filtrar} className="grid gap-2 border-b p-4">
                    <Label htmlFor="buscar-aprobaciones">
                        Buscar solicitudes
                    </Label>
                    <div className="flex flex-wrap items-end gap-2">
                        <Input
                            id="buscar-aprobaciones"
                            type="search"
                            placeholder="Nombre de la actividad"
                            maxLength={255}
                            value={form.data.buscar}
                            onChange={(evento) =>
                                form.setData('buscar', evento.target.value)
                            }
                            className="sm:max-w-sm"
                        />
                        <FiltroEstadoAprobacion
                            estado={form.data.estado_aprobacion}
                            cambiar={(valor) =>
                                form.setData('estado_aprobacion', valor)
                            }
                            textoInicial="Bandeja activa"
                        />
                        <Button type="submit" disabled={form.processing}>
                            Buscar
                        </Button>
                        {(buscar || estado) && (
                            <Button variant="ghost" asChild>
                                <Link href={index()}>Limpiar</Link>
                            </Button>
                        )}
                    </div>
                    <InputError message={form.errors.buscar} />
                </form>
                {solicitudes.data.length === 0 ? (
                    <p className="p-8 text-center text-sm text-muted-foreground">
                        {buscar || estado
                            ? 'Ninguna solicitud coincide con los filtros.'
                            : 'No hay solicitudes en la bandeja activa.'}
                    </p>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-180 text-left text-sm">
                            <caption className="sr-only">
                                Solicitudes por revisar
                            </caption>
                            <thead className="border-b bg-muted/40 text-muted-foreground">
                                <tr>
                                    {[
                                        'Actividad',
                                        'Solicitante',
                                        'Proyecto',
                                        'Fecha de envío',
                                        'Aprobación',
                                        'Trabajos por revisar',
                                        'Acción',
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
                                {solicitudes.data.map((solicitud) => (
                                    <tr key={solicitud.id}>
                                        <th
                                            scope="row"
                                            className="px-4 py-3 font-medium"
                                        >
                                            {solicitud.nombre_actividad}
                                        </th>
                                        <td className="px-4 py-3">
                                            {solicitud.solicitante ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {solicitud.proyecto ?? '—'}
                                        </td>
                                        <td className="px-4 py-3">
                                            {fechaVisible(
                                                solicitud.fecha_envio,
                                            )}
                                            {solicitud.fecha_reenvio && (
                                                <span className="block text-xs text-muted-foreground">
                                                    Reenviada el{' '}
                                                    {fechaVisible(
                                                        solicitud.fecha_reenvio,
                                                    )}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <div className="flex flex-wrap gap-1">
                                                {solicitud.estados.map(
                                                    (estadoTrabajo) => (
                                                        <EstadoAprobacion
                                                            key={estadoTrabajo}
                                                            estado={
                                                                estadoTrabajo
                                                            }
                                                        />
                                                    ),
                                                )}
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">
                                            {solicitud.trabajos_evaluables}
                                        </td>
                                        <td className="px-4 py-3">
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                            >
                                                <Link
                                                    href={show({
                                                        iniciativa:
                                                            solicitud.codigo,
                                                    })}
                                                >
                                                    {solicitud.puede_decidir &&
                                                    solicitud.trabajos_evaluables >
                                                        0
                                                        ? 'Revisar'
                                                        : 'Ver detalle'}
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                {solicitudes.total > 0 && (
                    <PaginacionResultados
                        {...solicitudes}
                        etiqueta="Paginación del catálogo"
                    />
                )}
            </section>
        </main>
    );
}
