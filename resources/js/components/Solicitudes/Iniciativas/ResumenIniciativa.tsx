import type {
    Catalogos,
    Formulario,
    Persona,
    ResumenEjecucion,
    TrabajoDetalle,
} from '@/types/Solicitudes/iniciativa';
import AvanceEjecucion from './AvanceEjecucion';
import type { DestinoRevision } from './campos-revision';
import InformacionGeneralLectura from './InformacionGeneralLectura';
import TrabajoIniciativaLectura from './TrabajoIniciativaLectura';

type Props = {
    observar?: (destino: DestinoRevision) => void;
    formulario: Formulario;
    catalogos: Catalogos;
    persona: Persona;
    ejecucion?: ResumenEjecucion;
    trabajosAccesibles?: number[];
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
    ejecucion,
    trabajosAccesibles = [],
}: Props) {
    return (
        <div className="grid min-w-0 items-start gap-3 xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
            <InformacionGeneralLectura
                formulario={formulario}
                catalogos={catalogos}
                persona={persona}
                registro={registro}
                observar={observar}
            />
            <section className="grid min-w-0 rounded-lg border bg-card">
                <h3 className="px-3 py-2.5 font-semibold sm:px-4">
                    Trabajos comunicacionales
                </h3>
                {ejecucion && (
                    <div className="grid gap-2 border-t px-3 py-2.5 sm:px-4">
                        <h4 className="text-sm font-medium">
                            Avance de ejecución
                        </h4>
                        <AvanceEjecucion resumen={ejecucion} desglose />
                    </div>
                )}
                <div className="divide-y border-t">
                    {formulario.trabajos.length === 0 && (
                        <p className="px-3 py-2.5 text-sm text-muted-foreground sm:px-4">
                            Sin trabajos registrados.
                        </p>
                    )}
                    {formulario.trabajos.map((trabajo) => {
                        const detalle = registro?.trabajos.find(
                            (detalle) => detalle.id === trabajo.id,
                        );

                        return (
                            <TrabajoIniciativaLectura
                                key={trabajo.clave}
                                trabajo={trabajo}
                                servicio={catalogos.servicios.find(
                                    (servicio) =>
                                        servicio.id === trabajo.servicio,
                                )}
                                detalle={detalle}
                                catalogos={catalogos}
                                iniciativa={registro?.id}
                                observar={observar}
                                puedeAbrirTrabajo={
                                    detalle !== undefined &&
                                    trabajosAccesibles.includes(detalle.id)
                                }
                                compacto
                            />
                        );
                    })}
                </div>
            </section>
        </div>
    );
}
