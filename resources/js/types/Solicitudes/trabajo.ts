import type { CatalogoPaginado } from './Catalogos/catalogo';
import type { EntregablesTrabajoProps } from './entregable';
import type {
    Catalogos,
    EventoIniciativa,
    Origen,
    TrabajoDetalle,
    TrabajoResumen,
} from './iniciativa';

export type OpcionTrabajo = { id: number; nombre: string };
export type PersonaTrabajo = { id: number; name: string };

export type ResponsableTrabajo = {
    usuario_id: number;
    nombre: string;
    principal: boolean;
};

export type AsignacionTrabajo = ResponsableTrabajo & {
    id: number;
    asignado_por: string;
    fecha_asignacion: string;
    desasignado_por: string | null;
    fecha_desasignacion: string | null;
    motivo_desasignacion: string | null;
};

export type TrabajoFila = TrabajoResumen & {
    iniciativa: { codigo: string; titulo: string; origen: Origen };
    responsables: ResponsableTrabajo[];
    prioridad_operativa: string | null;
    fecha_entrega_acordada: string | null;
    vencido: boolean;
    proximo_a_vencer: boolean;
};

export type TrabajoGestion = TrabajoDetalle &
    TrabajoFila & {
        version: number;
        prioridad_operativa_id: number | null;
        fecha_inicio_programada: string | null;
        fecha_inicio_real: string | null;
        fecha_finalizacion: string | null;
        fecha_cancelacion: string | null;
        indicaciones_internas: string | null;
        asignaciones: AsignacionTrabajo[];
        historial: EventoIniciativa[];
        observaciones: EventoIniciativa[];
    };

export type FiltrosTrabajo = Partial<{
    buscar: string | null;
    origen: Origen | null;
    tipo_servicio_id: number | string | null;
    responsable_id: number | string | null;
    estado_ejecucion: string | null;
    prioridad_operativa_id: number | string | null;
    vencidos: string | boolean | null;
    sin_asignar: string | boolean | null;
}>;

export type TrabajosListadoProps = {
    trabajos: CatalogoPaginado<TrabajoFila>;
    filtros: FiltrosTrabajo;
    servicios: OpcionTrabajo[];
    prioridades: OpcionTrabajo[];
    responsables: PersonaTrabajo[];
    misTrabajos: boolean;
    puedeVerMisTrabajos: boolean;
    puedeVerPlanificaciones: boolean;
};

export type PermisosTrabajo = {
    asignar: boolean;
    programar: boolean;
    ejecutar: boolean;
    cancelar: boolean;
    verInterno: boolean;
    verIniciativa: boolean;
};

export type TrabajoDetalleProps = EntregablesTrabajoProps & {
    trabajo: TrabajoGestion;
    catalogos: Catalogos;
    candidatos: PersonaTrabajo[];
    permisos: PermisosTrabajo;
    desdeMisTrabajos: boolean;
};

export type AccionEjecucion = {
    etiqueta: string;
    destino: 'en_curso' | 'en_pausa' | 'terminado' | 'cancelado';
};
