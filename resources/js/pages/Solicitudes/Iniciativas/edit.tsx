import { setLayoutProps } from '@inertiajs/react';
import IniciativaForm from '@/components/Solicitudes/Iniciativas/IniciativaForm';
import { edit, index, show } from '@/routes/iniciativas';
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
            { title: 'Iniciativas comunicacionales', href: index() },
            {
                title: iniciativa.codigo,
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
