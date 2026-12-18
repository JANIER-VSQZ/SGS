import type { PaginaConEnlaces } from '@/types/paginacion';
import type { LimitesAdjuntos, AdjuntoNuevo } from './adjunto';
import type { Opcion, Valores } from './campo';
import type { Revision } from './revision';

export type Origen = 'solicitud' | 'planificacion';
export type ServicioCodigo = 'cobertura' | 'video' | 'producto_grafico';
export type Servicio = Opcion & {
    id: number;
    codigo: ServicioCodigo;
    descripcion: string | null;
};
export type RequisitoAdjunto = Opcion & {
    id: number;
    tipo_servicio_id: number;
    ambito: 'iniciativa' | 'trabajo';
    cantidad_minima: number;
    cantidad_maxima: number | null;
    tamano_maximo_bytes: number | null;
    formatos_permitidos: string[] | null;
    permite_enlace_externo: boolean;
};
export type Catalogos = {
    proyectos: Opcion[];
    efemerides: Opcion[];
    prioridades: Opcion[];
    plataformas: Opcion[];
    modalidades: (Opcion & {
        permite_sede: boolean;
        permite_reunion_virtual: boolean;
    })[];
    tipos_cobertura: Opcion[];
    departamentos: Opcion[];
    municipios: (Opcion & { departamento_id: number })[];
    tipos_producto: Opcion[];
    dimensiones: (Opcion & { ancho: string; alto: string; unidad: string })[];
    unidades_medida: Opcion[];
    servicios: Servicio[];
    tipos_produccion: Opcion[];
    orientaciones: Opcion[];
    requisitos_adjuntos: RequisitoAdjunto[];
    limites_adjuntos: LimitesAdjuntos;
};

export type AdjuntoExistente = {
    es_interno: boolean;
    id: number;
    archivo_id: number;
    uso_archivo_id: number;
    uso: string;
    nombre: string;
    tipo: string | null;
    tamano_bytes: number | null;
    url_externa: string | null;
    descargable: boolean;
};
export type Adjuntos = {
    existentes: AdjuntoExistente[];
    eliminados: number[];
    nuevos: AdjuntoNuevo[];
};
export type Fila = { clave: string; valores: Valores };

export type TrabajoFormulario = {
    clave: string;
    id?: number;
    servicio: number;
    valores: Valores;
    cobertura: {
        valores: Valores;
        tipos_cobertura: number[];
        momentos_clave: Fila[];
        vocerias: Fila[];
        personas_testimonios: Fila[];
    };
    video: Valores;
    graficos: Fila[];
    adjuntos: Adjuntos;
};
export type Formulario = {
    origen: Origen;
    general: Valores;
    planificacion: Valores;
    relacionadaConEfemeride: boolean;
    trabajos: TrabajoFormulario[];
    adjuntos: Adjuntos;
};
export type Persona = { nombre: string | null; empleado: string | null };
export type TrabajoResumen = {
    id: number;
    codigo: string;
    titulo: string;
    servicio: string;
    estado_aprobacion: string;
    estado_ejecucion: string;
};
export type ResumenEjecucion = {
    estado:
        | 'sin_trabajos'
        | 'sin_trabajos_operativos'
        | 'sin_iniciar'
        | 'en_curso'
        | 'en_pausa'
        | 'terminado'
        | 'cancelado';
    porcentaje: number | null;
    operativos: number;
    sin_iniciar: number;
    en_curso: number;
    en_pausa: number;
    terminados: number;
    cancelados: number;
    vencidos: number;
};
export type Encabezado = {
    id: number;
    codigo: string;
    nombre_actividad: string;
    origen: Origen;
    proyecto: string | null;
    persona: string | null;
    fecha_registro: string | null;
    puede_editar: boolean;
    puede_cancelar: boolean;
};
export type IniciativaFila = Encabezado & {
    trabajos: TrabajoResumen[];
    resumen_ejecucion: ResumenEjecucion;
    fecha_ocurrencia?: string | null;
    efemeride?: string | null;
};
export type SolicitudListado = Encabezado & {
    grupo_aprobacion:
        | 'pendientes_revision'
        | 'esperando_correcciones'
        | 'resueltas'
        | 'otras';
    fecha_limite: string | null;
    puede_revisar: boolean;
};
export type TrabajoDetalle = TrabajoResumen & {
    tipo_servicio_id: number;
    prioridad_id: number;
    fecha_inicio_solicitada: string | null;
    fecha_entrega_solicitada: string;
    indicaciones_adicionales: string | null;
    cobertura:
        | (Valores & {
              tipos_cobertura: number[];
              momentos_clave: Valores[];
              vocerias: Valores[];
              personas_testimonios: Valores[];
          })
        | null;
    video: Valores | null;
    graficos: Valores[];
    adjuntos: AdjuntoExistente[];
    motivo_cancelacion: string | null;
    motivo_rechazo: string | null;
};
export type EventoIniciativa = {
    id: number;
    descripcion: string;
    persona: string;
    fecha: string | null;
};
export type SeguimientoTrabajo = {
    id: number;
    responsable: string | null;
    fecha_limite: string;
};
export type IniciativaDetalle = Encabezado & {
    resumen_ejecucion: ResumenEjecucion;
    puede_corregir: boolean;
    revisiones: Revision[];
    proyecto_id: number | null;
    fecha_inicio: string | null;
    fecha_finalizacion: string | null;
    objetivo_comunicacional: string;
    descripcion: string | null;
    publico_objetivo: string | null;
    mensaje_principal: string | null;
    observaciones: string | null;
    empleado: string | null;
    creador: string;
    fecha_envio: string | null;
    planificacion: Valores | null;
    trabajos: TrabajoDetalle[];
    adjuntos: AdjuntoExistente[];
    historial: EventoIniciativa[];
    comentarios: EventoIniciativa[];
};
export type IniciativaEditable = Omit<
    IniciativaDetalle,
    'historial' | 'comentarios'
> & { version: number };
export type Filtros = Partial<
    Record<
        | 'buscar'
        | 'proyecto_id'
        | 'tipo_servicio_id'
        | 'estado_aprobacion'
        | 'estado_ejecucion'
        | 'solicitante_id'
        | 'desde'
        | 'hasta',
        string | null
    >
>;
export type ListadoProps = {
    soloPlanificaciones: boolean;
    filtros: Filtros;
    proyectos: Opcion[];
    servicios: Opcion[];
    solicitantes: { id: number; name: string }[] | null;
    puedeCrear: boolean;
} & (
    | {
          navegacionSolicitudes?: undefined;
          iniciativas: PaginaConEnlaces<IniciativaFila>;
      }
    | {
          navegacionSolicitudes: { puedeVerPropias: boolean };
          iniciativas: PaginaConEnlaces<SolicitudListado>;
      }
);
