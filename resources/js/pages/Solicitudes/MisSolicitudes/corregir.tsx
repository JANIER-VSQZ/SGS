import { setLayoutProps } from '@inertiajs/react';
import IniciativaForm from '@/components/Solicitudes/Iniciativas/IniciativaForm';
import { corregir, index, show } from '@/routes/solicitudes';
import type {
    Catalogos,
    IniciativaEditable,
} from '@/types/Solicitudes/iniciativa';

export default function Corregir({
    iniciativa,
    catalogos,
}: {
    iniciativa: IniciativaEditable;
    catalogos: Catalogos;
}) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Mis solicitudes', href: index() },
            {
                title: iniciativa.nombre_actividad,
                href: show(iniciativa.codigo),
            },
            { title: 'Corregir solicitud', href: corregir(iniciativa.codigo) },
        ],
    });

    const revision = iniciativa.revisiones[0];
    if (!revision) {
        return null;
    }

    return (
        <IniciativaForm
            key={iniciativa.id}
            iniciativa={iniciativa}
            catalogos={catalogos}
            persona={{
                nombre: iniciativa.persona,
                empleado: iniciativa.empleado,
            }}
            correccion={revision}
        />
    );
}
