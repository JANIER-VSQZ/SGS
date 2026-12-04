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
    requerido?: boolean;
    max?: number;
    min?: number;
    opciones?: Opcion[];
};

const texto = (nombre: string, etiqueta: string, max = 255): Campo => ({
    nombre,
    etiqueta,
    max,
});
const parrafo = (nombre: string, etiqueta: string): Campo => ({
    nombre,
    etiqueta,
    tipo: 'parrafo',
    max: 10000,
});
const fecha = (nombre: string, etiqueta: string, requerido = false): Campo => ({
    nombre,
    etiqueta,
    tipo: 'datetime-local',
    requerido,
});
const opcion = (
    nombre: string,
    etiqueta: string,
    opciones: Opcion[],
    requerido = false,
): Campo => ({ nombre, etiqueta, tipo: 'select', opciones, requerido });
const marca = (nombre: string, etiqueta: string): Campo => ({
    nombre,
    etiqueta,
    tipo: 'boolean',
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
        ),
        requerido: true,
    },
    opcion('proyecto_id', 'Proyecto', catalogos.proyectos),
    {
        ...parrafo('objetivo_comunicacional', 'Objetivo comunicacional'),
        requerido: true,
    },
    parrafo('descripcion', 'Descripción'),
    parrafo('publico_objetivo', 'Público objetivo'),
    parrafo('mensaje_principal', 'Mensaje principal'),
    parrafo('observaciones', 'Observaciones'),
];
export const camposPlanificacion = (catalogos: Catalogos): Campo[] => [
    opcion('efemerides_id', 'Efeméride', catalogos.efemerides),
    fecha('fecha_ocurrencia', 'Fecha y hora de la actividad'),
];
export const camposTrabajo = (catalogos: Catalogos): Campo[] => [
    { ...texto('titulo', 'Título del trabajo'), requerido: true },
    opcion('prioridad_id', 'Prioridad', catalogos.prioridades, true),
    fecha(
        'fecha_entrega_solicitada',
        'Fecha y hora de entrega solicitada',
        true,
    ),
    parrafo('indicaciones_adicionales', 'Indicaciones adicionales'),
];
export const camposCobertura = (catalogos: Catalogos): Campo[] => [
    opcion(
        'modalidad_id',
        'Modalidad de cobertura',
        catalogos.modalidades,
        true,
    ),
    {
        nombre: 'publico_participante',
        etiqueta: 'Cantidad de participantes',
        tipo: 'number',
        min: 0,
        requerido: true,
    },
    fecha('fecha_inicio_evento', 'Inicio del evento', true),
    fecha('fecha_fin_actividad', 'Fin de la actividad'),
    fecha('fecha_limite_cobertura', 'Fecha límite de cobertura'),
    opcion('municipio_id', 'Municipio', catalogos.municipios),
    texto('lugar_evento', 'Lugar del evento'),
    parrafo('direccion', 'Dirección'),
    {
        nombre: 'enlace_ubicacion',
        etiqueta: 'Enlace de ubicación',
        tipo: 'url',
        max: 2048,
    },
    {
        nombre: 'enlace_reunion_virtual',
        etiqueta: 'Enlace de reunión virtual',
        tipo: 'url',
        max: 2048,
    },
    parrafo('historias_relevantes', 'Historias relevantes'),
    parrafo('requerimientos_especiales', 'Requerimientos especiales'),
    marca('requiere_transporte', 'Requiere transporte'),
    marca('requiere_hospedaje', 'Requiere hospedaje'),
];
export const camposMomento: Campo[] = [
    { ...texto('nombre', 'Nombre', 150), requerido: true },
    parrafo('descripcion', 'Descripción'),
    fecha('fecha_inicio', 'Inicio'),
    fecha('fecha_fin', 'Fin'),
];
export const camposVoceria: Campo[] = [
    { ...texto('nombre', 'Nombre', 150), requerido: true },
    { ...texto('cargo', 'Cargo', 150), requerido: true },
    { ...texto('disponibilidad', 'Disponibilidad', 150), requerido: true },
];
export const camposTestimonio: Campo[] = [
    { ...texto('nombre', 'Nombre', 150), requerido: true },
    { ...texto('organizacion', 'Organización', 150), requerido: true },
    texto('rol', 'Rol', 100),
    texto('dato_contacto', 'Dato de contacto'),
    texto('responsable_enlace', 'Responsable de enlace', 150),
];
export const camposVideo = (catalogos: Catalogos): Campo[] => [
    opcion(
        'tipo_produccion',
        'Tipo de producción',
        catalogos.tipos_produccion,
        true,
    ),
    opcion('orientacion', 'Orientación', catalogos.orientaciones),
    {
        nombre: 'duracion_estimada_segundos',
        etiqueta: 'Duración estimada en segundos',
        tipo: 'number',
        min: 1,
    },
    texto('formato_video', 'Formato de video', 50),
    texto('resolucion', 'Resolución', 30),
    texto('relacion_aspecto', 'Relación de aspecto', 20),
    marca('requiere_grabacion', 'Requiere grabación'),
    marca('requiere_subtitulos', 'Requiere subtítulos'),
    marca('requiere_locucion', 'Requiere locución'),
];
export const camposGraficos = (catalogos: Catalogos): Campo[] => [
    opcion('tipo_producto_id', 'Tipo de producto', catalogos.tipos_producto),
    opcion('dimensiones_id', 'Dimensiones', catalogos.dimensiones, true),
    {
        nombre: 'cantidad_piezas',
        etiqueta: 'Cantidad de piezas',
        tipo: 'number',
        min: 1,
        requerido: true,
    },
    parrafo('descripcion', 'Descripción'),
    parrafo('contenido_textual', 'Contenido textual'),
    parrafo('indicaciones_diseno', 'Indicaciones de diseño'),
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
        if (
            campo.tipo === 'number' &&
            (!Number.isInteger(Number(valor)) ||
                Number(valor) < (campo.min ?? 0) ||
                Number(valor) > 4294967295)
        ) {
            errores[ruta] =
                'Ingresa un número entero dentro del rango permitido.';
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
