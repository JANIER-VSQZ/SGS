import { PaginacionResultados } from '@/components/paginacion';
import type { PaginaConEnlaces } from '@/types/paginacion';
import type {
    Encabezado,
    IniciativaFila,
} from '@/types/Solicitudes/iniciativa';
import TarjetaIniciativa from './TarjetaIniciativa';

export default function TarjetasCampanas({
    campanas,
    filtrado,
    onCancelar,
}: {
    campanas: PaginaConEnlaces<IniciativaFila>;
    filtrado: boolean;
    onCancelar: (iniciativa: Encabezado) => void;
}) {
    return (
        <>
            {campanas.data.length === 0 ? (
                <p className="px-4 py-10 text-center text-sm text-muted-foreground">
                    {campanas.total > 0
                        ? 'No hay campañas en esta página.'
                        : filtrado
                          ? 'No hay campañas que coincidan con los filtros.'
                          : 'Aún no hay campañas registradas.'}
                </p>
            ) : (
                <div className="@container bg-muted/20 p-4 sm:p-5">
                    <ul className="grid grid-cols-1 gap-3 md:@xl:grid-cols-2 md:@3xl:grid-cols-3">
                        {campanas.data.map((campana) => (
                            <li key={campana.id} className="min-w-0">
                                <TarjetaIniciativa
                                    campana={campana}
                                    onCancelar={onCancelar}
                                />
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            <PaginacionResultados
                {...campanas}
                etiqueta="Paginación de campañas"
            />
        </>
    );
}
