import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import CancelarIniciativaDialog from '@/components/Solicitudes/Iniciativas/CancelarIniciativaDialog';
import FiltrosIniciativas from '@/components/Solicitudes/Iniciativas/FiltrosIniciativas';
import TablaIniciativas from '@/components/Solicitudes/Iniciativas/TablaIniciativas';
import { Button } from '@/components/ui/button';
import { useFlashToast } from '@/hooks/use-flash-toast';
import { create, index } from '@/routes/iniciativas';
import type {
    IniciativaFila,
    ListadoProps,
} from '@/types/Solicitudes/iniciativa';

const titulo = 'Iniciativas comunicacionales';

export default function Index({
    iniciativas,
    filtros,
    proyectos,
    servicios,
    solicitantes,
    puedeCrear,
}: ListadoProps) {
    const [cancelacion, setCancelacion] = useState<IniciativaFila | null>(null);
    useFlashToast();

    return (
        <main className="flex min-w-0 flex-col gap-6 p-4 sm:p-6">
            <Head title={titulo} />
            <header className="flex flex-wrap items-center justify-between gap-3">
                <div className="grid gap-1">
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {titulo}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Consulta y gestiona las solicitudes y planificaciones de
                        Comunicaciones.
                    </p>
                </div>
                {puedeCrear && (
                    <Button asChild>
                        <Link href={create()}>
                            <Plus /> Registrar iniciativa
                        </Link>
                    </Button>
                )}
            </header>
            <section
                className="min-w-0 rounded-xl border bg-card"
                aria-label="Listado de iniciativas"
            >
                <FiltrosIniciativas
                    key={JSON.stringify(filtros)}
                    filtros={filtros}
                    proyectos={proyectos}
                    servicios={servicios}
                    solicitantes={solicitantes}
                />
                <TablaIniciativas
                    iniciativas={iniciativas}
                    filtrado={Object.values(filtros).some(Boolean)}
                    onCancelar={setCancelacion}
                />
            </section>
            {cancelacion && (
                <CancelarIniciativaDialog
                    iniciativa={cancelacion}
                    cerrar={() => setCancelacion(null)}
                />
            )}
        </main>
    );
}

Index.layout = { breadcrumbs: [{ title: titulo, href: index() }] };
