import { createContext, useContext } from 'react';
import type { TrabajoFormulario } from '@/types/Solicitudes/iniciativa';
import type { Observacion } from '@/types/Solicitudes/revision';

export const ContextoCorreccion = createContext<{
    observaciones: Observacion[];
    trabajos: TrabajoFormulario[];
} | null>(null);

export function useObservacionesCampo(ruta: string) {
    const contexto = useContext(ContextoCorreccion);
    const coincidencia = /^trabajos\.(\d+)\.(.+)$/.exec(ruta);
    const trabajo = coincidencia && contexto?.trabajos[Number(coincidencia[1])];
    const campo = coincidencia
        ? coincidencia[2].replace(/^(graficos)\.\d+\./, '$1.')
        : ruta;
    return (
        contexto?.observaciones.filter((observacion) =>
            coincidencia
                ? trabajo &&
                  observacion.tipo === 'trabajo' &&
                  observacion.referencia?.trabajo === trabajo.id &&
                  observacion.campo === campo
                : observacion.tipo === 'campo' && observacion.campo === campo,
        ) ?? []
    );
}

export function useObservacionesTrabajo(trabajo?: number) {
    const contexto = useContext(ContextoCorreccion);
    return (
        contexto?.observaciones.filter(
            (observacion) =>
                trabajo !== undefined &&
                observacion.tipo === 'trabajo' &&
                observacion.referencia?.trabajo === trabajo,
        ) ?? []
    );
}

export function useObservacionesAdjunto(trabajo?: number, adjunto?: number) {
    const contexto = useContext(ContextoCorreccion);
    return (
        contexto?.observaciones.filter(
            (observacion) =>
                observacion.referencia?.trabajo === trabajo &&
                (adjunto === undefined
                    ? observacion.tipo === 'archivo_faltante'
                    : observacion.tipo === 'archivo' &&
                      observacion.referencia?.adjunto === adjunto),
        ) ?? []
    );
}
