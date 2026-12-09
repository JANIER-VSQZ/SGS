import type { Campo } from '@/types/Solicitudes/campo';
import type { Catalogos } from '@/types/Solicitudes/iniciativa';
import { fecha, opcion, parrafo, texto } from './campos-formulario';

export { esEnlace, extraerCampos, validarCampos } from './campos-formulario';
export {
    campoDepartamento,
    campoDimension,
    camposCobertura,
    camposCoberturaVisibles,
    camposGraficos,
    camposMedidas,
    camposMomento,
    camposProducto,
    camposTestimonio,
    camposVideo,
    camposVoceria,
    modalidadCobertura,
    videoPersonalizado,
} from './campos-servicios';

export const camposGenerales = (catalogos: Catalogos): Campo[] => [
    {
        ...texto(
            'nombre_actividad',
            'Nombre de la actividad, evento o campaña',
            'Ej. Feria comunitaria de agua y saneamiento',
        ),
        requerido: true,
    },
    opcion(
        'proyecto_id',
        'Proyecto',
        catalogos.proyectos,
        'Selecciona el proyecto asociado',
    ),
    {
        ...parrafo(
            'objetivo_comunicacional',
            'Objetivo comunicacional',
            'Describe qué se quiere lograr con la comunicación.',
        ),
        requerido: true,
    },
    parrafo(
        'descripcion',
        'Descripción',
        'Resume la actividad y el contexto en que se realizará.',
    ),
    parrafo(
        'publico_objetivo',
        'Público objetivo',
        'Indica a quién va dirigida la actividad o el mensaje.',
    ),
    parrafo(
        'mensaje_principal',
        'Mensaje principal',
        'Escribe la idea central que quieres transmitir.',
    ),
    parrafo(
        'observaciones',
        'Observaciones',
        'Añade indicaciones que se deban tomar en cuenta.',
    ),
];

export const camposPlanificacion = (catalogos: Catalogos): Campo[] => [
    fecha('fecha_ocurrencia', 'Fecha y hora de la campaña'),
    opcion(
        'efemerides_id',
        'Efeméride',
        catalogos.efemerides,
        'Selecciona la fecha festiva o emblemática',
    ),
];

export const camposTrabajo = (catalogos: Catalogos): Campo[] => [
    {
        ...texto(
            'titulo',
            'Título del trabajo',
            'Ej. Video de invitación a la feria',
        ),
        requerido: true,
    },
    opcion(
        'prioridad_id',
        'Prioridad',
        catalogos.prioridades,
        'Selecciona la prioridad del trabajo',
        true,
    ),
    fecha(
        'fecha_entrega_solicitada',
        'Fecha y hora de entrega solicitada',
        true,
    ),
    parrafo(
        'indicaciones_adicionales',
        'Indicaciones adicionales',
        'Describe aspectos que debe considerar el equipo de Comunicaciones.',
    ),
];
