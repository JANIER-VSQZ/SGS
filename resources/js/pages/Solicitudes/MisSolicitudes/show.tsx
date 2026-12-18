import { Head, setLayoutProps } from '@inertiajs/react';
import CorregirSolicitudAviso from '@/components/Solicitudes/Iniciativas/CorregirSolicitudAviso';
import DetalleIniciativa from '@/components/Solicitudes/Iniciativas/DetalleIniciativa';
import EncabezadoDetalleIniciativa from '@/components/Solicitudes/Iniciativas/EncabezadoDetalleIniciativa';
import { formularioInicial } from '@/components/Solicitudes/Iniciativas/formulario-iniciativa';
import EntregablesSolicitud from '@/components/Solicitudes/Trabajos/Entregables/EntregablesSolicitud';
import { index, show } from '@/routes/solicitudes';
import type { EntregablesPorTrabajo } from '@/types/Solicitudes/entregable';
import type {
    Catalogos,
    IniciativaDetalle,
    SeguimientoTrabajo,
} from '@/types/Solicitudes/iniciativa';

export default function Show({
    iniciativa,
    catalogos,
    entregablesPorTrabajo,
    trabajosAccesibles,
    seguimientoTrabajos,
}: {
    iniciativa: IniciativaDetalle;
    catalogos: Catalogos;
    entregablesPorTrabajo: EntregablesPorTrabajo[];
    trabajosAccesibles?: number[];
    seguimientoTrabajos?: SeguimientoTrabajo[];
}) {
    const listado = { title: 'Mis solicitudes', href: index() };
    setLayoutProps({
        breadcrumbs: [
            listado,
            {
                title: iniciativa.nombre_actividad,
                href: show(iniciativa.codigo),
            },
        ],
    });

    return (
        <main className="mx-auto grid w-full max-w-[100rem] min-w-0 gap-4 p-3 sm:px-5 sm:py-5">
            <Head title={iniciativa.nombre_actividad} />
            <EncabezadoDetalleIniciativa
                iniciativa={iniciativa}
                listado={listado}
            />
            <CorregirSolicitudAviso iniciativa={iniciativa} />
            <DetalleIniciativa
                iniciativa={iniciativa}
                formulario={formularioInicial(catalogos, iniciativa)}
                catalogos={catalogos}
                trabajosAccesibles={trabajosAccesibles}
                seguimientoTrabajos={seguimientoTrabajos}
            />
            <EntregablesSolicitud
                iniciativa={iniciativa.codigo}
                trabajos={entregablesPorTrabajo}
            />
        </main>
    );
}
