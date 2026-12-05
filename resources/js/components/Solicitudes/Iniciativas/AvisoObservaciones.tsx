import type { Observacion } from '@/types/Solicitudes/revision';

export const accionesArchivo = {
    revisar: 'Revisar adjunto',
    reemplazar: 'Reemplazar adjunto',
    eliminar: 'Retirar adjunto',
};

export default function AvisoObservaciones({
    observaciones,
}: {
    observaciones: Observacion[];
}) {
    if (observaciones.length === 0) {
        return null;
    }

    return (
        <ul className="grid gap-1 rounded-md border border-amber-300 bg-amber-50 p-2 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100">
            {observaciones.map((observacion) => (
                <li
                    key={observacion.id}
                    className="wrap-break-word whitespace-pre-wrap"
                >
                    {observacion.accion_archivo && (
                        <strong>
                            {accionesArchivo[observacion.accion_archivo]} ·{' '}
                        </strong>
                    )}
                    {observacion.descripcion}
                </li>
            ))}
        </ul>
    );
}
