import type {
    Catalogos,
    Errores,
    Opcion,
    Valor,
    Valores,
} from '@/types/Solicitudes/iniciativa';

export type Campo = {
    nombre: string;
    etiqueta: string;
    tipo?:
        | 'texto'
        | 'parrafo'
        | 'datetime-local'
        | 'number'
        | 'url'
        | 'boolean'
        | 'select';
    placeholder?: string;
    requerido?: boolean;
    max?: number;
    min?: number;
    paso?: number;
    limiteNumerico?: number;
    opciones?: Opcion[];
};

const texto = (
    nombre: string,
    etiqueta: string,
    placeholder: string,
    max = 255,
): Campo => ({
    nombre,
    etiqueta,
    placeholder,
    max,
});
const parrafo = (
    nombre: string,
    etiqueta: string,
    placeholder: string,
): Campo => ({
    ...texto(nombre, etiqueta, placeholder, 10000),
    tipo: 'parrafo',
});
const fecha = (nombre: string, etiqueta: string, requerido = false): Campo => ({
    nombre,
    etiqueta,
    tipo: 'datetime-local',
    placeholder: 'Selecciona la fecha y la hora.',
    requerido,
});
const opcion = (
    nombre: string,
    etiqueta: string,
    opciones: Opcion[],
    placeholder: string,
    requerido = false,
): Campo => ({
    nombre,
    etiqueta,
    tipo: 'select',
    opciones,
    placeholder,
    requerido,
});
const marca = (nombre: string, etiqueta: string): Campo => ({
    nombre,
    etiqueta,
    tipo: 'boolean',
});
const enlace = (
    nombre: string,
    etiqueta: string,
    placeholder: string,
): Campo => ({
    nombre,
    etiqueta,
    tipo: 'url',
    max: 2048,
    placeholder,
});

export const origenes = [
    { id: 'solicitud', nombre: 'Solicitud' },
    { id: 'planificacion', nombre: 'Planificación' },
];
export const aprobaciones = [
    { id: 'pendiente', nombre: 'Pendiente' },
    { id: 'en_revision', nombre: 'En revisión' },
    { id: 'requiere_cambios', nombre: 'Requiere cambios' },
    { id: 'aceptada', nombre: 'Aceptada' },
    { id: 'rechazada', nombre: 'Rechazada' },
    { id: 'retirada', nombre: 'Retirada' },
];
export const ejecuciones = [
    { id: 'sin_iniciar', nombre: 'Sin iniciar' },
    { id: 'en_curso', nombre: 'En curso' },
    { id: 'en_pausa', nombre: 'En pausa' },
    { id: 'terminado', nombre: 'Terminado' },
    { id: 'cancelado', nombre: 'Cancelado' },
];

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
    fecha('fecha_ocurrencia', 'Fecha y hora de la actividad'),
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

const camposDeSede = [
    'municipio_id',
    'lugar_evento',
    'direccion',
    'enlace_ubicacion',
];

export const campoDepartamento = (catalogos: Catalogos): Campo =>
    opcion(
        'departamento_id',
        'Departamento',
        catalogos.departamentos,
        'Selecciona un departamento para filtrar los municipios',
    );

export function modalidadCobertura(catalogos: Catalogos, valores: Valores) {
    return catalogos.modalidades.find(
        (modalidad) => String(modalidad.id) === String(valores.modalidad_id),
    );
}

export const camposCobertura = (catalogos: Catalogos): Campo[] => [
    opcion(
        'modalidad_id',
        'Modalidad de cobertura',
        catalogos.modalidades,
        'Selecciona la modalidad del evento',
        true,
    ),
    {
        nombre: 'publico_participante',
        etiqueta: 'Cantidad de participantes',
        tipo: 'number',
        min: 0,
        requerido: true,
        placeholder: 'Ej. 50',
    },
    parrafo(
        'entidades_participantes',
        'Entidades participantes',
        'Escribe los nombres de las instituciones, redes, cooperantes y otras entidades participantes, uno por línea.',
    ),
    marca('requiere_transporte', 'Requiere transporte'),
    marca('requiere_hospedaje', 'Requiere hospedaje'),
    fecha('fecha_inicio_evento', 'Inicio del evento', true),
    fecha('fecha_fin_actividad', 'Fin de la actividad'),
    fecha('fecha_limite_cobertura', 'Fecha límite de cobertura'),
    opcion(
        'municipio_id',
        'Municipio',
        catalogos.municipios,
        'Selecciona el municipio del evento',
    ),
    texto(
        'lugar_evento',
        'Lugar del evento',
        'Ej. Salón comunal del barrio El Centro',
    ),
    parrafo(
        'direccion',
        'Dirección',
        'Escribe la dirección y las referencias para llegar.',
    ),
    enlace(
        'enlace_ubicacion',
        'Enlace de ubicación',
        'Pega el enlace del mapa o de la ubicación.',
    ),
    enlace(
        'enlace_reunion_virtual',
        'Enlace de reunión virtual',
        'Pega el enlace de Zoom, Meet o Teams.',
    ),
    parrafo(
        'requerimientos_especiales',
        'Requerimientos especiales',
        'Indica necesidades de acceso, equipo o apoyo durante la cobertura.',
    ),
];

export function camposCoberturaVisibles(
    catalogos: Catalogos,
    valores: Valores,
): Campo[] {
    const modalidad = modalidadCobertura(catalogos, valores);
    return camposCobertura(catalogos).filter(({ nombre }) => {
        if (nombre === 'enlace_reunion_virtual') {
            return modalidad?.permite_reunion_virtual === true;
        }
        return (
            !camposDeSede.includes(nombre) || modalidad?.permite_sede === true
        );
    });
}

export const camposMomento: Campo[] = [
    {
        ...texto('nombre', 'Nombre', 'Ej. Apertura del evento', 150),
        requerido: true,
    },
    parrafo(
        'descripcion',
        'Descripción',
        'Describe qué sucederá en este momento.',
    ),
    fecha('fecha_inicio', 'Inicio'),
    fecha('fecha_fin', 'Fin'),
];
export const camposVoceria: Campo[] = [
    {
        ...texto(
            'nombre',
            'Nombre',
            'Nombre completo de la persona vocera',
            150,
        ),
        requerido: true,
    },
    {
        ...texto('cargo', 'Cargo', 'Ej. Coordinadora del proyecto', 150),
        requerido: true,
    },
    {
        ...texto(
            'disponibilidad',
            'Disponibilidad',
            'Ej. De 10:00 a 11:00 a. m.',
            150,
        ),
        requerido: true,
    },
];
export const camposTestimonio: Campo[] = [
    {
        ...texto('nombre', 'Nombre', 'Nombre completo de la persona', 150),
        requerido: true,
    },
    {
        ...texto(
            'organizacion',
            'Organización',
            'Ej. Patronato de la comunidad',
            150,
        ),
        requerido: true,
    },
    texto('rol', 'Rol', 'Ej. Participante del taller', 100),
    texto(
        'dato_contacto',
        'Dato de contacto',
        'Escribe un teléfono o correo de contacto.',
    ),
    texto(
        'responsable_enlace',
        'Responsable de enlace',
        'Indica quién coordinará el contacto.',
        150,
    ),
];

const opcionesVideo = (valores: string[]): Opcion[] =>
    valores.map((valor) => ({ id: valor, nombre: valor }));

export const camposVideo = (catalogos: Catalogos): Campo[] => [
    opcion(
        'tipo_produccion',
        'Tipo de producción',
        catalogos.tipos_produccion,
        'Selecciona el trabajo de producción requerido',
        true,
    ),
    opcion(
        'orientacion',
        'Orientación',
        catalogos.orientaciones,
        'Selecciona la orientación del video',
    ),
    {
        nombre: 'duracion_estimada_segundos',
        etiqueta: 'Duración estimada en segundos',
        tipo: 'number',
        min: 1,
        placeholder: 'Ej. 90',
    },
    {
        ...texto('formato_video', 'Formato de video', 'Ej. WebM', 50),
        opciones: opcionesVideo(['MP4', 'MOV', 'AVI', 'WebM', 'MKV']),
    },
    {
        ...texto('resolucion', 'Resolución', 'Ej. 1440 × 1080 píxeles', 30),
        opciones: [
            { id: '1280x720', nombre: '1280 × 720 (HD)' },
            { id: '1920x1080', nombre: '1920 × 1080 (Full HD)' },
            { id: '1080x1920', nombre: '1080 × 1920 (Full HD vertical)' },
            { id: '1080x1080', nombre: '1080 × 1080 (cuadrado)' },
            { id: '2560x1440', nombre: '2560 × 1440 (QHD)' },
            { id: '3840x2160', nombre: '3840 × 2160 (4K UHD)' },
        ],
    },
    {
        ...texto('relacion_aspecto', 'Relación de aspecto', 'Ej. 2.39:1', 20),
        opciones: opcionesVideo(['16:9', '9:16', '1:1', '4:3', '4:5', '21:9']),
    },
    marca('requiere_grabacion', 'Requiere grabación'),
    marca('requiere_subtitulos', 'Requiere subtítulos'),
    marca('requiere_locucion', 'Requiere locución'),
];

export function videoPersonalizado(campo: Campo, valores: Valores): boolean {
    const seleccion = valores[campo.nombre];
    return (
        campo.tipo !== 'select' &&
        Boolean(campo.opciones) &&
        (valores[campo.nombre + '_otro'] === true ||
            (Boolean(seleccion) &&
                !campo.opciones?.some(({ id }) => id === seleccion)))
    );
}

export const camposProducto = (catalogos: Catalogos): Campo[] => [
    opcion(
        'tipo_producto_id',
        'Tipo de producto',
        catalogos.tipos_producto,
        'Selecciona el tipo de pieza gráfica',
    ),
    {
        nombre: 'cantidad_piezas',
        etiqueta: 'Cantidad de piezas',
        tipo: 'number',
        min: 1,
        requerido: true,
        placeholder: 'Ej. 2',
    },
    parrafo(
        'descripcion',
        'Descripción',
        'Describe la pieza gráfica que necesitas.',
    ),
    parrafo(
        'contenido_textual',
        'Contenido textual',
        'Escribe el texto que debe aparecer en la pieza.',
    ),
    parrafo(
        'indicaciones_diseno',
        'Indicaciones de diseño',
        'Indica lineamientos de color, estilo o composición.',
    ),
];

export function campoDimension(catalogos: Catalogos): Campo {
    const formato = new Intl.NumberFormat('es-HN', {
        maximumFractionDigits: 2,
        useGrouping: false,
    });
    return opcion(
        'dimensiones_id',
        'Dimensiones',
        catalogos.dimensiones.map((dimension) => ({
            ...dimension,
            nombre:
                dimension.nombre +
                ' · ' +
                formato.format(Number(dimension.ancho)) +
                ' × ' +
                formato.format(Number(dimension.alto)) +
                ' ' +
                dimension.unidad,
        })),
        'Selecciona un tamaño del catálogo u Otro',
    );
}

export const camposMedidas = (catalogos: Catalogos): Campo[] => [
    {
        nombre: 'ancho_personalizado',
        etiqueta: 'Ancho',
        tipo: 'number',
        min: 0.01,
        paso: 0.01,
        limiteNumerico: 99999999.99,
        requerido: true,
        placeholder: 'Ej. 21',
    },
    {
        nombre: 'alto_personalizado',
        etiqueta: 'Alto',
        tipo: 'number',
        min: 0.01,
        paso: 0.01,
        limiteNumerico: 99999999.99,
        requerido: true,
        placeholder: 'Ej. 29.70',
    },
    opcion(
        'unidad_medida_personalizada',
        'Unidad de medida',
        catalogos.unidades_medida,
        'Selecciona la unidad para el ancho y el alto',
        true,
    ),
];

export const camposGraficos = (catalogos: Catalogos): Campo[] => [
    ...camposProducto(catalogos),
    campoDimension(catalogos),
    ...camposMedidas(catalogos),
];

export function extraerCampos(
    campos: Campo[],
    origen: object | null | undefined,
): Valores {
    return Object.fromEntries(
        campos.map((campo) => {
            const valor: unknown = origen && Reflect.get(origen, campo.nombre);
            if (
                typeof valor === 'string' ||
                typeof valor === 'number' ||
                typeof valor === 'boolean'
            ) {
                return [campo.nombre, valor];
            }

            return [campo.nombre, campo.tipo === 'boolean' ? false : null];
        }),
    );
}

export function esEnlace(valor: Valor | undefined): boolean {
    if (typeof valor !== 'string') {
        return false;
    }
    try {
        return ['http:', 'https:'].includes(new URL(valor).protocol);
    } catch {
        return false;
    }
}

export function validarCampos(
    campos: Campo[],
    valores: Valores,
    prefijo = '',
): Errores {
    const errores: Errores = {};
    for (const campo of campos) {
        const valor = valores[campo.nombre];
        const ruta = prefijo + campo.nombre;
        if (
            valor == null ||
            (typeof valor === 'string' && valor.trim() === '')
        ) {
            if (campo.requerido) {
                errores[ruta] = 'Este campo es obligatorio.';
            }
            continue;
        }
        if (campo.tipo === 'number') {
            const formatoValido =
                campo.paso === 0.01
                    ? /^\d+(\.\d{1,2})?$/.test(String(valor))
                    : Number.isInteger(Number(valor));
            if (
                !formatoValido ||
                Number(valor) < (campo.min ?? 0) ||
                Number(valor) > (campo.limiteNumerico ?? 4294967295)
            ) {
                errores[ruta] =
                    campo.paso === 0.01
                        ? 'Ingresa una medida válida con hasta dos decimales.'
                        : 'Ingresa un número entero dentro del rango permitido.';
            }
        } else if (campo.tipo === 'url' && !esEnlace(valor)) {
            errores[ruta] =
                'Ingresa un enlace válido que comience con http:// o https://.';
        } else if (
            typeof valor === 'string' &&
            campo.max &&
            valor.length > campo.max
        ) {
            errores[ruta] =
                'El texto supera el límite de ' + campo.max + ' caracteres.';
        }
    }
    return errores;
}

export function fechaVisible(valor: Valor | undefined): string {
    if (typeof valor !== 'string' || !valor) {
        return '—';
    }
    const fecha = new Date(valor);

    return Number.isNaN(fecha.getTime())
        ? valor
        : new Intl.DateTimeFormat('es-HN', {
              dateStyle: 'medium',
              timeStyle: 'short',
          }).format(fecha);
}
