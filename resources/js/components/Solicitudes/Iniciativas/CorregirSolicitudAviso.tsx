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
        <section className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 p-4 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100">
            <div>
                <h2 className="font-semibold">
                    La solicitud requiere correcciones
                </h2>
                <p className="text-sm">
                    Comunicaciones solicitó cambios el{' '}
                    {fechaVisible(revision.fecha)}. Consulta las observaciones
                    de la ronda {revision.ronda}.
                </p>
            </div>
            {iniciativa.puede_corregir && (
                <Button asChild>
                    <Link href={corregir(iniciativa.codigo)}>
                        <Pencil /> Corregir solicitud
                    </Link>
                </Button>
            )}
        </section>
    );
}
