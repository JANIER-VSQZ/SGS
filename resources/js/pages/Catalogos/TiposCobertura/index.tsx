import CatalogoForm from '@/components/Solicitudes/Catalogos/CatalogoForm';
import CatalogoPage from '@/components/Solicitudes/Catalogos/CatalogoPage';
import {
    estado,
    index,
    store,
    update,
} from '@/routes/catalogos/tipos-cobertura';
import type {
    CampoCatalogo,
    CatalogoProps,
    ColumnaCatalogo,
    RegistroCatalogo,
} from '@/types/Solicitudes/Catalogos/catalogo';

interface TipoCobertura extends RegistroCatalogo {
    descripcion: string | null;
}

const titulo = 'Servicios de cobertura';
const rutas = { index, store, update, estado };

const columnas: ColumnaCatalogo<TipoCobertura>[] = [
    { titulo: 'Descripción', contenido: (registro) => registro.descripcion },
];
const campos: CampoCatalogo<TipoCobertura>[] = [
    { nombre: 'nombre', etiqueta: 'Nombre', maxLength: 100 },
    {
        nombre: 'descripcion',
        etiqueta: 'Descripción',
        tipo: 'textarea',
        maxLength: 10000,
    },
];

export default function Index(props: CatalogoProps<TipoCobertura>) {
    return (
        <CatalogoPage
            {...props}
            titulo={titulo}
            descripcion="Administra los servicios que pueden formar parte de una cobertura comunicacional."
            crear="Nuevo servicio de cobertura"
            rutas={rutas}
            columnas={columnas}
            formulario={(dialogo) => (
                <CatalogoForm
                    {...dialogo}
                    titulo={
                        dialogo.registro
                            ? 'Editar servicio de cobertura'
                            : 'Nuevo servicio de cobertura'
                    }
                    campos={campos}
                    rutas={rutas}
                    ayuda="Indica un nombre o una descripción para identificar el servicio."
                />
            )}
        />
    );
}

Index.layout = {
    breadcrumbs: [{ title: titulo, href: index() }],
};
