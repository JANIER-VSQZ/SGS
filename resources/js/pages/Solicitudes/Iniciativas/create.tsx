import { setLayoutProps } from '@inertiajs/react';
import IniciativaForm from '@/components/Solicitudes/Iniciativas/IniciativaForm';
import { store } from '@/routes/iniciativas';
import { create, index } from '@/routes/planificaciones';
import type { Catalogos, Persona } from '@/types/Solicitudes/iniciativa';

export default function Create(props: {
    catalogos: Catalogos;
    persona: Persona;
    envio: string;
}) {
    const listado = index();
    const titulo = 'Nueva campaña';
    setLayoutProps({
        breadcrumbs: [
            { title: 'Campañas', href: listado },
            { title: titulo, href: create() },
        ],
    });

    return (
        <IniciativaForm
            {...props}
            origenInicial="planificacion"
            navegacionRegistro={{ titulo, destino: store.url(), listado }}
        />
    );
}
