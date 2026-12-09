import type { LimitesAdjuntos } from '@/types/Solicitudes/adjunto';

export type DestinoEntregable = 'publicacion' | 'impresion' | 'entrega';
export type EstadoDestino = 'no_aplica' | 'pendiente' | 'realizado';

export type ArchivoEntregable = {
    id: number;
    nombre: string;
    uso_archivo_id: number;
    uso: string;
    tipo: string | null;
    tamano_bytes: number | null;
    es_interno: boolean;
    es_enlace: boolean;
    descargable: boolean;
};

export type PublicacionEntregable = {
    id: number;
    plataforma_id: number;
    plataforma: string;
    estado: 'pendiente' | 'programada' | 'publicada' | 'cancelada' | null;
    fecha_programada: string | null;
    fecha_publicacion: string | null;
    url_publicacion: string | null;
    texto_publicacion: string | null;
    observaciones: string | null;
    responsable: string | null;
    publicador: string | null;
    permisos: { editar: boolean; confirmar: boolean; cancelar: boolean };
};

type EntregableRecibido = {
    id: number;
    nombre: string;
    descripcion: string | null;
    fecha_entrega: string | null;
    archivos: ArchivoEntregable[];
};

export type EntregableTrabajo = EntregableRecibido & {
    observaciones: string | null;
    creado_por: string | null;
    se_publica: boolean;
    se_imprime: boolean;
    se_entrega: boolean;
    destinos: Record<DestinoEntregable, EstadoDestino>;
    cantidad_impresiones: number | null;
    fecha_impresion: string | null;
    impreso_por: string | null;
    entregado_por: string | null;
    publicaciones: PublicacionEntregable[];
    permisos: {
        editar: boolean;
        editarArchivos: boolean;
        destinosBloqueados: Record<DestinoEntregable, boolean>;
        eliminar: boolean;
        registrarImpresion: boolean;
        corregirImpresion: boolean;
        registrarEntrega: boolean;
        gestionarPublicaciones: boolean;
    };
};

export type EntregablesPorTrabajo = {
    trabajo_codigo: string;
    trabajo_titulo: string;
    entregables: EntregableRecibido[];
};

export type PlataformaEntregable = { id: number; nombre: string };
export type UsoEntregable = {
    id: number;
    nombre: string;
    permite_enlace_externo: boolean;
};

export type EntregablesTrabajoProps = {
    puedeVerEntregables: boolean;
    puedeCrearEntregable: boolean;
    entregables: EntregableTrabajo[];
    plataformas: PlataformaEntregable[];
    usosEntregable: UsoEntregable[];
    limitesEntregables: LimitesAdjuntos;
};
