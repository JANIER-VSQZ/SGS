import { Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { ReactNode } from 'react';
import BadgeEstado from '@/components/badge-estado';
import { EstadoAprobacion } from '@/components/Solicitudes/EstadosTrabajo';
import { ejecuciones } from '@/components/Solicitudes/opciones-trabajo';
import type { BreadcrumbItem } from '@/types';
import type { IniciativaDetalle } from '@/types/Solicitudes/iniciativa';

export default function EncabezadoDetalleIniciativa({
    iniciativa,
    listado,
    acciones,
}: {
    iniciativa: IniciativaDetalle;
    listado: BreadcrumbItem;
    acciones?: ReactNode;
}) {
    return (
        <header className="grid gap-3 pb-1">
            <Link
                href={listado.href}
                className="inline-flex w-fit items-center gap-2 rounded-sm text-sm font-semibold text-green-dark underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-ring"
            >
                <ArrowLeft aria-hidden="true" className="size-4" />
                Volver a {listado.title.toLowerCase()}
            </Link>
            <div className="flex flex-wrap items-start justify-between gap-x-5 gap-y-3">
                <div className="min-w-0">
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                        <h1 className="text-2xl leading-tight font-semibold tracking-tight wrap-anywhere sm:text-3xl xl:text-4xl">
                            {iniciativa.nombre_actividad}
                        </h1>
                        <EstadoIniciativa iniciativa={iniciativa} />
                    </div>
                    {iniciativa.proyecto && (
                        <p className="mt-1 text-sm wrap-anywhere text-muted-foreground sm:text-base">
                            {iniciativa.proyecto}
                        </p>
                    )}
                </div>
                {acciones && (
                    <div className="flex flex-wrap gap-2 empty:hidden">
                        {acciones}
                    </div>
                )}
            </div>
        </header>
    );
}

function EstadoIniciativa({ iniciativa }: { iniciativa: IniciativaDetalle }) {
    const { estado } = iniciativa.resumen_ejecucion;
    const ejecucion = ejecuciones.find(({ id }) => id === estado);
    if (ejecucion) {
        const etiqueta =
            estado === 'terminado'
                ? 'Terminada'
                : estado === 'cancelado'
                  ? 'Cancelada'
                  : ejecucion.nombre;

        return (
            <BadgeEstado
                estado={estado}
                variant="secondary"
                className="rounded-full px-2.5"
            >
                {etiqueta}
            </BadgeEstado>
        );
    }

    const aprobacion = iniciativa.trabajos[0]?.estado_aprobacion;

    return aprobacion &&
        iniciativa.trabajos.every(
            (trabajo) => trabajo.estado_aprobacion === aprobacion,
        ) ? (
        <EstadoAprobacion estado={aprobacion} />
    ) : null;
}
