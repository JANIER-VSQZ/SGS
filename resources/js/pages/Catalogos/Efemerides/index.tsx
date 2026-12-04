import CatalogoFiltroCampo from '@/components/Solicitudes/Catalogos/CatalogoFiltroCampo';
import CatalogoPage from '@/components/Solicitudes/Catalogos/CatalogoPage';
import EfemerideForm from '@/components/Solicitudes/Catalogos/Efemerides/EfemerideForm';
import { estado, index, store, update } from '@/routes/catalogos/efemerides';
import type {
    CatalogoProps,
    ColumnaCatalogo,
} from '@/types/Solicitudes/Catalogos/catalogo';
import { meses } from '@/types/Solicitudes/Catalogos/efemeride';
import type {
    Efemeride,
    EfemeridesPaginadas,
    FiltrosEfemeride,
    ProyectoParaEfemeride,
} from '@/types/Solicitudes/Catalogos/efemeride';

interface Props extends Omit<
    CatalogoProps<Efemeride, FiltrosEfemeride>,
    'registros'
> {
    efemerides: EfemeridesPaginadas;
    proyectos: ProyectoParaEfemeride[];
}

const titulo = 'Efemérides';
const rutas = { index, store, update, estado };
const recurrencias = [
    { valor: 'anual', texto: 'Anual' },
    { valor: 'unica', texto: 'Única' },
];
const columnas: ColumnaCatalogo<Efemeride>[] = [
    {
        titulo: 'Fecha',
        contenido: ({ es_recurrente, dia, mes, fecha }) => {
            if (es_recurrente && dia !== null && mes !== null) {
                return `${dia} de ${meses[mes - 1].toLowerCase()}`;
            }

            return fecha?.split('-').reverse().join('/');
        },
    },
    {
        titulo: 'Recurrencia',
        contenido: ({ es_recurrente }) => (es_recurrente ? 'Anual' : 'Única'),
    },
    {
        titulo: 'Días de anticipación',
        contenido: ({ dias_anticipacion }) => dias_anticipacion,
    },
    {
        titulo: 'Proyecto',
        contenido: ({ proyecto }) => proyecto?.nombre ?? 'Institucional',
    },
    { titulo: 'Descripción', contenido: ({ descripcion }) => descripcion },
];

export default function Index({ efemerides, proyectos, ...props }: Props) {
    return (
        <CatalogoPage
            {...props}
            registros={efemerides}
            titulo={titulo}
            descripcion="Administra las fechas conmemorativas institucionales y de los proyectos."
            crear="Nueva efeméride"
            rutas={rutas}
            columnas={columnas}
            buscar="Nombre o descripción"
            filtrosAdicionales={(errors) => (
                <CatalogoFiltroCampo
                    nombre="recurrencia"
                    etiqueta="Recurrencia"
                    valor={props.filtros.recurrencia}
                    opciones={recurrencias}
                    error={errors.recurrencia}
                />
            )}
            formulario={({ registro, ...dialogo }) => (
                <EfemerideForm
                    {...dialogo}
                    efemeride={registro}
                    proyectos={proyectos}
                />
            )}
        />
    );
}

Index.layout = {
    breadcrumbs: [{ title: titulo, href: index() }],
};
