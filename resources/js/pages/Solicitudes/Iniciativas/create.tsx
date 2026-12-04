import { setLayoutProps } from '@inertiajs/react';
import IniciativaForm from '@/components/Solicitudes/Iniciativas/IniciativaForm';
import { create, index } from '@/routes/iniciativas';
import {
    create as crearPlanificacion,
    index as planificaciones,
} from '@/routes/planificaciones';
import type { Catalogos, Persona } from '@/types/Solicitudes/iniciativa';

export default function Create({
    soloPlanificaciones,
    ...props
}: {
    catalogos: Catalogos;
    persona: Persona;
    envio: string;
    puedePlanificar: boolean;
    soloPlanificaciones: boolean;
}) {
    const listado = soloPlanificaciones ? planificaciones() : index();
    const titulo = soloPlanificaciones ? 'Nueva planificación' : 'Registrar';
    setLayoutProps({
        breadcrumbs: [
            {
                title: soloPlanificaciones
                    ? 'Planificaciones'
                    : 'Iniciativas comunicacionales',
                href: listado,
            },
            {
                title: titulo,
                href: soloPlanificaciones ? crearPlanificacion() : create(),
            },
        ],
    });

    return (
        <IniciativaForm
            key={soloPlanificaciones ? 'planificacion' : 'iniciativa'}
            {...props}
            puedePlanificar={props.puedePlanificar && !soloPlanificaciones}
            origenInicial={soloPlanificaciones ? 'planificacion' : 'solicitud'}
            navegacionRegistro={
                soloPlanificaciones ? { titulo, listado } : undefined
            }
        />
    );
}
