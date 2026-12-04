import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Pencil, XCircle } from 'lucide-react';
import { useState } from 'react';
import CancelarIniciativaDialog from '@/components/Solicitudes/Iniciativas/CancelarIniciativaDialog';
import { fechaVisible } from '@/components/Solicitudes/Iniciativas/campos-iniciativa';
import { formularioInicial } from '@/components/Solicitudes/Iniciativas/formulario-iniciativa';
import ResumenIniciativa from '@/components/Solicitudes/Iniciativas/ResumenIniciativa';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { edit, index, show } from '@/routes/iniciativas';
import { index as planificaciones } from '@/routes/planificaciones';
import type {
    Catalogos,
    EventoIniciativa,
    IniciativaDetalle,
} from '@/types/Solicitudes/iniciativa';

function Eventos({
    titulo,
    eventos,
}: {
    titulo: string;
    eventos: EventoIniciativa[];
}) {
    if (eventos.length === 0) {
        return null;
    }
    return (
        <section className="grid gap-2 rounded-lg border p-4 sm:p-5">
            <h2 className="font-semibold">{titulo}</h2>
            <ul className="divide-y">
                {eventos.map((evento) => (
                    <li key={evento.id} className="grid gap-1 py-2 text-sm">
                        <p className="wrap-break-word whitespace-pre-wrap">
                            {evento.descripcion}
                        </p>
                        <p className="text-xs text-muted-foreground">
                            {evento.persona} · {fechaVisible(evento.fecha)}
                        </p>
                    </li>
                ))}
            </ul>
        </section>
    );
}

export default function Show({
    iniciativa,
    catalogos,
}: {
    iniciativa: IniciativaDetalle;
    catalogos: Catalogos;
}) {
    const [confirmar, setConfirmar] = useState(false);
    const esPlanificacion = iniciativa.origen === 'planificacion';
    useFlashToast();
    setLayoutProps({
        breadcrumbs: [
            esPlanificacion
                ? { title: 'Planificaciones', href: planificaciones() }
                : { title: 'Iniciativas comunicacionales', href: index() },
            {
                title: iniciativa.codigo,
                href: show({ codigo: iniciativa.codigo }),
            },
        ],
    });

    return (
        <main className="flex min-w-0 flex-col gap-5 p-4 sm:p-6">
            <Head title={iniciativa.nombre_actividad} />
            <header className="flex flex-wrap items-start justify-between gap-3">
                <div className="grid gap-1">
                    <p className="text-xs wrap-anywhere text-muted-foreground">
                        {iniciativa.codigo}
                    </p>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {iniciativa.nombre_actividad}
                    </h1>
                </div>
                <div className="flex flex-wrap gap-2">
                    {iniciativa.puede_editar && (
                        <Button variant="outline" asChild>
                            <Link href={edit(iniciativa.id)}>
                                <Pencil /> Editar
                            </Link>
                        </Button>
                    )}
                    {iniciativa.puede_cancelar && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setConfirmar(true)}
                        >
                            <XCircle />{' '}
                            {esPlanificacion
                                ? 'Cancelar planificación'
                                : 'Cancelar iniciativa'}
                        </Button>
                    )}
                </div>
            </header>
            <ResumenIniciativa
                formulario={formularioInicial(catalogos, iniciativa)}
                catalogos={catalogos}
                persona={{
                    nombre: iniciativa.persona,
                    empleado: iniciativa.empleado,
                }}
                registro={iniciativa}
            />
            <Eventos
                titulo="Observaciones registradas"
                eventos={iniciativa.comentarios}
            />
            <Eventos titulo="Historial" eventos={iniciativa.historial} />
            {confirmar && (
                <CancelarIniciativaDialog
                    iniciativa={iniciativa}
                    cerrar={() => setConfirmar(false)}
                />
            )}
        </main>
    );
}
