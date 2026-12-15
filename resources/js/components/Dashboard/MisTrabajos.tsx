import { Link } from '@inertiajs/react';
import { EstadoEjecucion } from '@/components/Solicitudes/EstadosTrabajo';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { fechaVisible } from '@/lib/formato';
import { mis, show } from '@/routes/trabajos';
import type { TrabajoDashboard } from '@/types/dashboard';

export default function MisTrabajos({
    trabajos,
    zonaHoraria,
}: {
    trabajos: TrabajoDashboard[];
    zonaHoraria: string;
}) {
    return (
        <section
            aria-labelledby='titulos-mis-trabajos'
            className='grid min-w-0 gap-3 rounded-xl border bg-card p-4 text-card-foreground'
        >
            <header className='flex flex-wrap items-center justify-between gap-3'>
                <h2 id='titulo-mis-trabajos' className='text-lg font-semibold'>
                    Mis trabajos
                </h2>
                <Button className='flex flex-wrap items-center justify-between gap-3'>
                    <Link href={mis()}>Ver todos mis trabajos</Link>
                </Button>
            </header>
            {trabajos.length === 0 ? (
                <p className='text-sm text-muted-foreground'>
                    No tienes trabajos activos asignados.
                </p>
            ) : (
                <ul className='divide-y'>
                    {trabajos.map((trabajo) => (
                        <li
                            key={trabajo.codigo}
                            className='grid min-w-0 gap-2 py-3'
                        >
                            <h3 className='text-sm font-medium wrap-anywhere'>
                                <Link
                                    href={show(trabajo.codigo, {
                                        query: { desde: 'mis' },
                                    })}
                                    className='rounded-sm hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring'
                                >
                                    {trabajo.titulo}
                                </Link>
                            </h3>

                            <p className='text-sm text-muted-foreground'>
                                {trabajo.servicio}
                            </p>

                            <div className='text-sm text-muted-foreground'>
                                <EstadoEjecucion
                                    estado={trabajo.estado_ejecucion}
                                />

                                {trabajo.principal && (
                                    <Badge variant='outline'>
                                        Responsable Principal
                                    </Badge>
                                )}

                                {trabajo.vencido && (
                                    <Badge
                                        variant='outline'
                                        className='border-destructive/40 text-destructive'
                                    >
                                        Vencido
                                    </Badge>
                                )}
                            </div>
                            
                            <p className='text-sm text-muted-foreground'>
                                Plazo {' '}
                                <time dateTime={trabajo.fecha_limite}>
                                    {fechaVisible(trabajo.fecha_limite, {
                                        dateStyle: 'medium',
                                        timeStyle: 'short',
                                        timeZone: zonaHoraria,
                                    })}
                                </time>
                            </p>

                        </li>
                    ))}
                </ul>
            )}
        </section>
    )
}