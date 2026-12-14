import { setLayoutProps } from '@inertiajs/react';
import IniciativaForm from '@/components/Solicitudes/Iniciativas/IniciativaForm';
import { edit, show } from '@/routes/iniciativas';
import type { BreadcrumbItem } from '@/types';
import type {
    Catalogos,
    IniciativaEditable,
} from '@/types/Solicitudes/iniciativa';

export default function Edit({
    catalogos,
    iniciativa,
    listado,
}: {
    catalogos: Catalogos;
    iniciativa: IniciativaEditable;
    listado: BreadcrumbItem;
}) {
    setLayoutProps({
        breadcrumbs: [
            listado,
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
