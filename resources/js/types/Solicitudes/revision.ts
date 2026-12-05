export type TipoObservacion =
    | 'general'
    | 'campo'
    | 'trabajo'
    | 'archivo'
    | 'archivo_faltante';
export type AccionArchivo = 'revisar' | 'reemplazar' | 'eliminar';
export type DestinoObservacion = {
    tipo: TipoObservacion;
    campo?: string;
    trabajo_id?: number;
    adjunto_id?: number;
    accion_archivo?: AccionArchivo;
};
export type BorradorObservacion = DestinoObservacion & { descripcion: string };
export type Observacion = {
    id: number;
    tipo: TipoObservacion;
    campo: string | null;
    accion_archivo: AccionArchivo | null;
    referencia: {
        trabajo?: number;
        adjunto?: number;
        titulo?: string;
        codigo?: string;
        archivo?: string | null;
    } | null;
    descripcion: string;
    estado: 'pendiente' | 'atendida' | 'respondida' | 'resuelta';
    respuesta: string | null;
    ronda_resolucion: number | null;
};

export type Revision = {
    id: number;
    ronda: number;
    version: number;
    revisor: string;
    fecha: string | null;
    decision: 'aceptada' | 'rechazada' | 'requiere_cambios';
    motivo: string | null;
    observaciones: Observacion[];
    reenvio: {
        version: number;
        fecha: string;
        antes: Record<string, unknown>;
        despues: Record<string, unknown>;
    } | null;
};

export type RespuestasRevision = Record<
    number,
    { atendida: boolean; respuesta: string }
>;
