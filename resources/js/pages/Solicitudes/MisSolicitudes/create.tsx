import IniciativaForm from '@/components/Solicitudes/Iniciativas/IniciativaForm';
import { create, index, store } from '@/routes/solicitudes';
import type { Catalogos, Persona } from '@/types/Solicitudes/iniciativa';

export default function Create(props: {
    catalogos: Catalogos;
    persona: Persona;
    envio: string;
}) {
    return (
        <IniciativaForm
            {...props}
            puedePlanificar={false}
            navegacionRegistro={{
                titulo: 'Nueva Solicitud',
                destino: store.url(),
                listado: index(),
            }}
        />
    );
}

Create.layout = {
    breadcrumbs: [
        { title: 'Mis Solicitudes', href: index() },
        { title: 'Nueva Solicitud', href: create() },
    ],
};
