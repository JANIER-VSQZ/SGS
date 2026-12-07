import { cn } from '@/lib/utils';
import type {
    Catalogos,
    Formulario,
    Persona,
    TrabajoDetalle,
} from '@/types/Solicitudes/iniciativa';
import type { DestinoRevision } from './campos-revision';
import InformacionGeneralLectura from './InformacionGeneralLectura';
import TrabajoIniciativaLectura from './TrabajoIniciativaLectura';

type Props = {
    observar?: (destino: DestinoRevision) => void;
    formulario: Formulario;
    catalogos: Catalogos;
    persona: Persona;
    registro?: {
        id: number;
        creador: string;
        fecha_registro: string | null;
        fecha_envio: string | null;
        trabajos: TrabajoDetalle[];
    };
};

export default function ResumenIniciativa({
    formulario,
    catalogos,
    persona,
    registro,
    observar,
}: Props) {
    const compacto = registro !== undefined;
    return (
        <div
            className={cn(
                'grid',
                compacto
                    ? 'items-start gap-3 xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]'
                    : 'gap-5',
            )}
        >
            <InformacionGeneralLectura
                formulario={formulario}
                catalogos={catalogos}
                persona={persona}
                registro={registro}
                observar={observar}
                compacto={compacto}
            />
            <section
                className={cn(
                    'grid min-w-0',
                    compacto ? 'rounded-lg border bg-card' : 'gap-3',
                )}
            >
                <h3
                    className={cn(
                        'font-semibold',
                        compacto && 'px-3 py-2.5 sm:px-4',
                    )}
                >
                    Trabajos comunicacionales
                </h3>
                <div
                    className={cn(
                        compacto ? 'divide-y border-t' : 'grid gap-3',
                    )}
                >
                    {formulario.trabajos.length === 0 && (
                        <p
                            className={cn(
                                'text-sm text-muted-foreground',
                                compacto && 'px-3 py-2.5 sm:px-4',
                            )}
                        >
                            Sin trabajos registrados.
                        </p>
                    )}
                    {formulario.trabajos.map((trabajo) => (
                        <TrabajoIniciativaLectura
                            key={trabajo.clave}
                            trabajo={trabajo}
                            servicio={catalogos.servicios.find(
                                (servicio) => servicio.id === trabajo.servicio,
                            )}
                            detalle={registro?.trabajos.find(
                                (detalle) => detalle.id === trabajo.id,
                            )}
                            catalogos={catalogos}
                            iniciativa={registro?.id}
                            observar={observar}
                            compacto={compacto}
                        />
                    ))}
                </div>
            </section>
        </div>
    );
}
