import { descargar } from '@/routes/iniciativas';
import { descargar as descargarTrabajo } from '@/routes/trabajos';
import type { AdjuntoExistente } from '@/types/Solicitudes/iniciativa';

export function tamano(bytes: number): string {
    const formato = new Intl.NumberFormat('es-HN', {
        maximumFractionDigits: 1,
    });
    return bytes >= 1024 * 1024
        ? formato.format(bytes / (1024 * 1024)) + ' MB'
        : formato.format(bytes / 1024) + ' KB';
}

export function EnlaceAdjunto({
    adjunto,
    iniciativa,
    descargaTrabajo,
}: {
    adjunto: AdjuntoExistente;
    iniciativa?: number;
    descargaTrabajo?: string;
}) {
    if (adjunto.url_externa) {
        return (
            <a
                href={adjunto.url_externa}
                target="_blank"
                rel="noreferrer"
                className="font-medium wrap-break-word underline underline-offset-2"
            >
                {adjunto.nombre}
            </a>
        );
    }
    const urlDescarga = descargaTrabajo
        ? descargarTrabajo.url([descargaTrabajo, adjunto.id])
        : iniciativa
          ? descargar.url([iniciativa, adjunto.archivo_id])
          : null;
    if (adjunto.descargable && urlDescarga) {
        return (
            <a
                href={urlDescarga}
                className="font-medium wrap-break-word underline underline-offset-2"
            >
                {adjunto.nombre}
            </a>
        );
    }

    return (
        <span className="font-medium wrap-break-word">{adjunto.nombre}</span>
    );
}
