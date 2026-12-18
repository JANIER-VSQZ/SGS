import CatalogoForm from '@/components/Solicitudes/Catalogos/CatalogoForm';
import CatalogoPage from '@/components/Solicitudes/Catalogos/CatalogoPage';
import {
    estado,
    index,
    store,
    update,
} from '@/routes/catalogos/plataformas';
import type {
    CampoCatalogo,
    CatalogoProps,
    RegistroCatalogo,
} from '@/types/Solicitudes/Catalogos/catalogo';

const titulo = 'Plataformas';
const rutas = { index, store, update, estado };

const campos: CampoCatalogo<RegistroCatalogo>[] = [
    {nombre: 'nombre', etiqueta: 'Nombre', maxLength:100},
];

export default function Index(props: CatalogoProps<RegistroCatalogo>){
    return (
        <CatalogoPage
            {...props}
            titulo={titulo}
            descripcion='Administra las plataformas disponiles para publicaciones'
            crear= 'Nueva Plataforma'
            rutas={rutas}
            columnas={[]}
            formulario={(dialogo)=>(
                <CatalogoForm
                    {...dialogo}
                    titulo = {
                        dialogo.registro
                            ? 'Editar Plataforma'
                            : 'Nueva Plataforma'
                    }
                    campos={campos}
                    rutas={rutas}
                    ayuda='Escribe el nombre de la plataforma'
                />
            )}
        />
    );
}

Index.layout = {
    breadcrumbs: [{title: titulo, href: index()}]
}

