export type AdjuntoNuevo = {
    reemplaza_id?: number;
    clave: string;
    uso_archivo_id: number;
    archivo: File | null;
    url_externa: string;
};

export type LimitesAdjuntos = {
    max_archivo_kb: number;
    max_total_kb: number;
    max_archivos: number;
    extensiones: string[];
};
