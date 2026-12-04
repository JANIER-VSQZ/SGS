import IniciativaForm from '@/components/Solicitudes/Iniciativas/IniciativaForm';
import { create, index } from '@/routes/iniciativas';
import type { Catalogos, Persona } from '@/types/Solicitudes/iniciativa';

export default function Create(props: {
    catalogos: Catalogos;
    persona: Persona;
    envio: string;
    puedePlanificar: boolean;
}) {
    return <IniciativaForm {...props} />;
}

Create.layout = {
    breadcrumbs: [
        { title: 'Iniciativas comunicacionales', href: index() },
        { title: 'Registrar', href: create() },
    ],
};
