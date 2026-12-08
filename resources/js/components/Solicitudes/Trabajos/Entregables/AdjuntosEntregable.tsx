import { Download, FileText, Link2 } from 'lucide-react';
import { tamano } from '@/components/Solicitudes/Iniciativas/EnlaceAdjunto';
import type { ArchivoEntregable } from '@/types/Solicitudes/entregable';

export function DatosAdjunto({
    archivo,
    href,
    mostrarVisibilidad = false,
}: {
    archivo: ArchivoEntregable;
    href?: string;
    mostrarVisibilidad?: boolean;
}) {
    const Icono = archivo.es_enlace ? Link2 : FileText;

    return (
        <div className="flex min-w-0 items-start gap-2">
            <Icono
                aria-hidden="true"
                className="mt-0.5 size-4 shrink-0 text-muted-foreground"
            />
            <div className="min-w-0">
                {href && archivo.descargable ? (
                    <a
                        href={href}
                        target={archivo.es_enlace ? '_blank' : undefined}
                        rel={archivo.es_enlace ? 'noreferrer' : undefined}
                        className="inline-flex items-baseline gap-1.5 text-sm font-medium wrap-anywhere underline underline-offset-2"
                    >
                        {archivo.nombre}
                        {archivo.es_enlace ? (
                            <span className="sr-only">
                                {' '}
                                (se abre en otra pestaña)
                            </span>
                        ) : (
                            <Download
                                aria-hidden="true"
                                className="size-3 shrink-0 self-center"
                            />
                        )}
                    </a>
                ) : (
                    <p className="text-sm font-medium wrap-anywhere">
                        {archivo.nombre}
                    </p>
                )}
                <p className="text-xs wrap-anywhere text-muted-foreground">
                    {archivo.uso}
                    {archivo.es_enlace && ' · Enlace externo'}
                    {archivo.tamano_bytes !== null &&
                        ' · ' + tamano(archivo.tamano_bytes)}
                    {mostrarVisibilidad &&
                        (archivo.es_interno ? ' · Interno' : ' · Compartible')}
                </p>
            </div>
        </div>
    );
}

export default function AdjuntosEntregable({
    archivos,
    descargar,
    mostrarVisibilidad,
}: {
    archivos: ArchivoEntregable[];
    descargar: (id: number) => string;
    mostrarVisibilidad?: boolean;
}) {
    if (archivos.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No hay archivos visibles.
            </p>
        );
    }

    return (
        <ul className="grid gap-2">
            {archivos.map((archivo) => (
                <li key={archivo.id}>
                    <DatosAdjunto
                        archivo={archivo}
                        href={descargar(archivo.id)}
                        mostrarVisibilidad={mostrarVisibilidad}
                    />
                </li>
            ))}
        </ul>
    );
}
