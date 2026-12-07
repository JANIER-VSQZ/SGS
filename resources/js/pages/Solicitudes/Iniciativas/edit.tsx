import { setLayoutProps } from '@inertiajs/react';
import IniciativaForm from '@/components/Solicitudes/Iniciativas/IniciativaForm';
import { edit, index, show } from '@/routes/iniciativas';
import { index as planificaciones } from '@/routes/planificaciones';
import type {
    Catalogos,
    IniciativaEditable,
} from '@/types/Solicitudes/iniciativa';

export default function Edit({
    catalogos,
    iniciativa,
}: {
    catalogos: Catalogos;
    iniciativa: IniciativaEditable;
}) {
    setLayoutProps({
        breadcrumbs: [
            iniciativa.origen === 'planificacion'
                ? { title: 'Campañas', href: planificaciones() }
                : { title: 'Iniciativas comunicacionales', href: index() },
            {
                title: iniciativa.nombre_actividad,
                href: show({ codigo: iniciativa.codigo }),
            },
            { title: 'Editar', href: edit(iniciativa.id) },
        ],
    });

    return (
        <IniciativaForm
            key={iniciativa.id}
            catalogos={catalogos}
            iniciativa={iniciativa}
            persona={{
                nombre: iniciativa.persona,
                empleado: iniciativa.empleado,
            }}
        />
    );
}
