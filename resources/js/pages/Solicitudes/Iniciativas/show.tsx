import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { useState } from 'react';
import CancelarIniciativaDialog from '@/components/Solicitudes/Iniciativas/CancelarIniciativaDialog';
import CorregirSolicitudAviso from '@/components/Solicitudes/Iniciativas/CorregirSolicitudAviso';
import DetalleIniciativa from '@/components/Solicitudes/Iniciativas/DetalleIniciativa';
import EncabezadoDetalleIniciativa from '@/components/Solicitudes/Iniciativas/EncabezadoDetalleIniciativa';
import { formularioInicial } from '@/components/Solicitudes/Iniciativas/formulario-iniciativa';
import RevisionSolicitudDetalle from '@/components/Solicitudes/Iniciativas/RevisionSolicitudDetalle';
import { Button } from '@/components/ui/button';
import { edit, show } from '@/routes/iniciativas';
import { show as mostrarAprobacion } from '@/routes/solicitudes/aprobaciones';
import type { BreadcrumbItem } from '@/types';
import type {
    Catalogos,
    IniciativaDetalle,
    SeguimientoTrabajo,
} from '@/types/Solicitudes/iniciativa';

export default function Show({
    iniciativa,
    catalogos,
    listado,
    evaluacion,
    trabajosAccesibles = [],
    seguimientoTrabajos = [],
}: {
    iniciativa: IniciativaDetalle;
    catalogos: Catalogos;
    listado: BreadcrumbItem;
    trabajosAccesibles?: number[];
    seguimientoTrabajos?: SeguimientoTrabajo[];
    evaluacion?: {
        version: number;
        cantidad: number;
        puedeSolicitarCambios: boolean;
    };
}) {
    const [confirmar, setConfirmar] = useState(false);
    const esPlanificacion = iniciativa.origen === 'planificacion';
    setLayoutProps({
        breadcrumbs: [
            listado,
            {
                title: iniciativa.nombre_actividad,
                href: evaluacion
                    ? mostrarAprobacion({ iniciativa: iniciativa.codigo })
                    : show({ codigo: iniciativa.codigo }),
            },
        ],
    });

    return (
        <main className="mx-auto grid w-full max-w-[100rem] min-w-0 gap-4 p-3 sm:px-5 sm:py-5">
            <Head title={iniciativa.nombre_actividad} />
            <EncabezadoDetalleIniciativa
                iniciativa={iniciativa}
                listado={listado}
                acciones={
                    !evaluacion && (
                        <>
                            {iniciativa.puede_editar && (
                                <Button size="sm" variant="outline" asChild>
                                    <Link href={edit(iniciativa.id)}>
                                        Editar
                                    </Link>
                                </Button>
                            )}
                            {iniciativa.puede_cancelar && (
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setConfirmar(true)}
                                >
                                    {esPlanificacion
                                        ? 'Cancelar campaña'
                                        : 'Cancelar iniciativa'}
                                </Button>
                            )}
                        </>
                    )
                }
            />
            {evaluacion ? (
                <RevisionSolicitudDetalle
                    key={iniciativa.codigo}
                    formulario={formularioInicial(catalogos, iniciativa)}
                    iniciativa={iniciativa}
                    catalogos={catalogos}
                    evaluacion={evaluacion}
                    trabajosAccesibles={trabajosAccesibles}
                    seguimientoTrabajos={seguimientoTrabajos}
                />
            ) : (
                <>
                    <CorregirSolicitudAviso iniciativa={iniciativa} />
                    <DetalleIniciativa
                        formulario={formularioInicial(catalogos, iniciativa)}
                        iniciativa={iniciativa}
                        catalogos={catalogos}
                        trabajosAccesibles={trabajosAccesibles}
                        seguimientoTrabajos={seguimientoTrabajos}
                    />
                </>
            )}
            {!evaluacion && confirmar && (
                <CancelarIniciativaDialog
                    iniciativa={iniciativa}
                    cerrar={() => setConfirmar(false)}
                />
            )}
        </main>
    );
}
