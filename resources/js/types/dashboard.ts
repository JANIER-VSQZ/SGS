import type { EventoCalendario } from './Solicitudes/calendario';
import type {
    EventoIniciativa,
    IniciativaFila,
    TrabajoResumen,
} from './Solicitudes/iniciativa';

export type CodigoEstadoAprobacion =
    | 'pendiente'
    | 'en_revision'
    | 'requiere_cambios'
    | 'aceptada'
    | 'rechazada'
    | 'retirada';

export type CodigoEstadoEjecucion =
    | 'sin_iniciar'
    | 'en_curso'
    | 'en_pausa'
    | 'terminado'
    | 'cancelado';

export type AccesoRapido =
    | 'nueva_solicitud'
    | 'nueva_planificacion'
    | 'mis_solicitudes'
    | 'mis_trabajos'
    | 'calendario'
    | 'revisar_solicitudes'
    | 'administrar_usuarios'
    | 'administrar_roles';

export type MotivoAtencion =
    | 'solicitud_requiere_cambios'
    | 'solicitud_reenviada'
    | 'solicitud_pendiente_revision'
    | 'trabajo_sin_asignar'
    | 'trabajo_vencido'
    | 'trabajo_proximo_a_vencer'
    | 'publicacion_vencida'
    | 'impresion_pendiente'
    | 'entrega_pendiente';

export type PeriodoDashboard = {
    inicio: string;
    fin_exclusivo: string;
};

export type EnlaceListado = {
    etiqueta: string;
    url: string;
};

export type FilaAtencion = {
    id: string;
    codigo: string;
    titulo: string;
    motivos: [MotivoAtencion, ...MotivoAtencion[]];
    fecha: string | null;
    url: string;
};

export type AtencionDashboard = {
    elementos: FilaAtencion[];
    enlaces: EnlaceListado[];
};

export type EventoAgenda = Pick<
    EventoCalendario,
    | 'id'
    | 'tipo'
    | 'titulo'
    | 'inicio'
    | 'fin'
    | 'dia_completo'
    | 'estado'
    | 'vencido'
> & {
    url_origen: string;
};

export type AgendaDashboard = {
    periodo: PeriodoDashboard;
    eventos: EventoAgenda[];
    url_calendario: string | null;
};

export type TrabajoDashboard = Pick<
    TrabajoResumen,
    'codigo' | 'titulo' | 'servicio'
> & {
    estado_ejecucion: CodigoEstadoEjecucion;
    fecha_limite: string;
    vencido: boolean;
    principal: boolean;
};

export type SolicitudDashboard = Pick<
    IniciativaFila,
    'codigo' | 'nombre_actividad'
> & {
    fecha_envio: string;
    estados_aprobacion: CodigoEstadoAprobacion[];
    puede_corregir: boolean;
};

export type EstadoTrabajosDashboard = {
    periodo: PeriodoDashboard;
    total: number;
    distribucion: Record<CodigoEstadoEjecucion, number>;
};

export type EventoActividad = Pick<EventoIniciativa, 'id' | 'descripcion'> & {
    accion: string;
    fecha: string;
    persona: string | null;
    url: string | null;
};

export type DashboardProps = {
    fechaActual: string;
    zonaHoraria: string;
    accesosRapidos: AccesoRapido[];
    requiereAtencion: AtencionDashboard | null;
    proximasActividades: AgendaDashboard | null;
    misTrabajos: TrabajoDashboard[] | null;
    misSolicitudes: SolicitudDashboard[] | null;
    estadoTrabajos: EstadoTrabajosDashboard | null;
    actividadReciente: EventoActividad[] | null;
};
