import { Link } from '@inertiajs/react';
import { Pencil } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { corregir } from '@/routes/solicitudes';
import type { IniciativaDetalle } from '@/types/Solicitudes/iniciativa';
import { fechaVisible } from './campos-iniciativa';

export default function CorregirSolicitudAviso({
    iniciativa,
}: {
    iniciativa: IniciativaDetalle;
}) {
    const revision = iniciativa.revisiones[0];
    if (
        revision?.decision !== 'requiere_cambios' ||
        revision.reenvio ||
        !iniciativa.trabajos.some(
            (trabajo) => trabajo.estado_aprobacion === 'requiere_cambios',
        )
    ) {
        return null;
    }

    return (
        <section className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-amber-300 bg-amber-50 px-3 py-2 text-amber-950 sm:px-4 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100">
            <div>
                <h2 className="font-semibold">
                    La solicitud requiere correcciones
                </h2>
                <p className="text-sm">
                    Comunicaciones solicitó cambios el{' '}
                    {fechaVisible(revision.fecha)}. Consulta las observaciones:{' '}
                    {revision.ronda}.
                </p>
            </div>
            {iniciativa.puede_corregir && (
                <Button size="sm" asChild>
                    <Link href={corregir(iniciativa.codigo)}>
                        <Pencil /> Corregir solicitud
                    </Link>
                </Button>
            )}
        </section>
    );
}
