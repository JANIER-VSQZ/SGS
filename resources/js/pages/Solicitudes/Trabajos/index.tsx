import { Head, Link, setLayoutProps } from '@inertiajs/react';
import FiltrosTrabajos from '@/components/Solicitudes/Trabajos/FiltrosTrabajos';
import TablaTrabajos from '@/components/Solicitudes/Trabajos/TablaTrabajos';
import { cn } from '@/lib/utils';
import { index, mis } from '@/routes/trabajos';
import type { TrabajosListadoProps } from '@/types/Solicitudes/trabajo';

export default function Index({
    trabajos,
    puedeVerMisTrabajos,
    ...opciones
}: TrabajosListadoProps) {
    const { misTrabajos, filtros } = opciones;
    const titulo = misTrabajos ? 'Mis trabajos' : 'Trabajos';
    setLayoutProps({
        breadcrumbs: [{ title: titulo, href: misTrabajos ? mis() : index() }],
    });

    return (
        <main className="flex min-w-0 flex-col gap-5 p-4 sm:p-6">
            <Head title={titulo} />
            <h1 className="text-2xl font-semibold tracking-tight">{titulo}</h1>
            {puedeVerMisTrabajos && (
                <nav
                    aria-label="Vistas de trabajos"
                    className="flex gap-5 border-b"
                >
                    {[
                        {
                            titulo: 'Listado de trabajos',
                            href: index(),
                            actual: !misTrabajos,
                        },
                        {
                            titulo: 'Mis trabajos',
                            href: mis(),
                            actual: misTrabajos,
                        },
                    ].map(({ titulo, href, actual }) => (
                        <Link
                            key={titulo}
                            href={href}
                            aria-current={actual ? 'page' : undefined}
                            className={cn(
                                'border-b-2 px-1 py-2.5 text-sm font-medium hover:text-foreground',
                                actual
                                    ? 'border-primary text-foreground'
                                    : 'border-transparent text-muted-foreground',
                            )}
                        >
                            {titulo}
                        </Link>
                    ))}
                </nav>
            )}
            <section
                aria-label={titulo}
                className="min-w-0 rounded-xl border bg-card"
            >
                <FiltrosTrabajos
                    key={JSON.stringify([misTrabajos, filtros])}
                    {...opciones}
                />
                <TablaTrabajos
                    trabajos={trabajos}
                    titulo={titulo}
                    misTrabajos={misTrabajos}
                    hayFiltros={Object.values(filtros).some(Boolean)}
                />
            </section>
        </main>
    );
}
