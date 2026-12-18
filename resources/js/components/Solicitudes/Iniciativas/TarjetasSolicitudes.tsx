import { PaginacionResultados } from '@/components/paginacion';
import { cn } from '@/lib/utils';
import type { PaginaConEnlaces } from '@/types/paginacion';
import type {
    Encabezado,
    SolicitudListado,
} from '@/types/Solicitudes/iniciativa';
import TarjetaIniciativa from './TarjetaIniciativa';

const grupos = [
    {
        id: 'pendientes_revision',
        titulo: 'Pendientes de revisión',
        acento: 'bg-amber-500',
    },
    {
        id: 'esperando_correcciones',
        titulo: 'Esperando correcciones',
        acento: 'bg-sky-500',
    },
    {
        id: 'resueltas',
        titulo: 'Aprobaciones y rechazos',
        acento: 'bg-indigo-500',
    },
    { id: 'otras', titulo: 'Otras solicitudes', acento: 'bg-muted-foreground' },
] as const;

export default function TarjetasSolicitudes({
    solicitudes,
    filtrado,
    onCancelar,
}: {
    solicitudes: PaginaConEnlaces<SolicitudListado>;
    filtrado: boolean;
    onCancelar: (solicitud: Encabezado) => void;
}) {
    if (solicitudes.total === 0) {
        return (
            <p className="px-4 py-10 text-center text-sm text-muted-foreground">
                {filtrado
                    ? 'No hay solicitudes que coincidan con los filtros.'
                    : 'Aún no hay solicitudes registradas.'}
            </p>
        );
    }

    return (
        <>
            <div className="@container grid gap-6 bg-muted/20 p-4 sm:p-5">
                {grupos.map(({ id, titulo, acento }) => {
                    const tarjetas = solicitudes.data.filter(
                        (solicitud) => solicitud.grupo_aprobacion === id,
                    );
                    if (tarjetas.length === 0) return null;

                    return (
                        <section
                            key={id}
                            className="grid gap-3"
                            aria-labelledby={`grupo-${id}`}
                        >
                            <h2
                                id={`grupo-${id}`}
                                className="flex items-center gap-2 text-base font-semibold"
                            >
                                <span
                                    aria-hidden="true"
                                    className={cn(
                                        'size-2 shrink-0 rounded-full',
                                        acento,
                                    )}
                                />
                                {titulo}
                            </h2>
                            <ul className="grid grid-cols-1 gap-3 md:@xl:grid-cols-2 md:@3xl:grid-cols-3">
                                {tarjetas.map((solicitud) => (
                                    <li
                                        key={solicitud.codigo}
                                        className="min-w-0"
                                    >
                                        <TarjetaIniciativa
                                            solicitud={solicitud}
                                            onCancelar={onCancelar}
                                        />
                                    </li>
                                ))}
                            </ul>
                        </section>
                    );
                })}
            </div>
            <PaginacionResultados
                {...solicitudes}
                etiqueta="Paginación de solicitudes"
            />
        </>
    );
}
