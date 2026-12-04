import type { Patrocinador } from './patrocinador';

export interface Proyecto {
    id: number;
    nombre: string;
    descripcion: string | null;
    patrocinador_id: number | null;
    patrocinador: Patrocinador | null;
    fecha_finalizacion: string | null;
    activo: boolean;
}

export interface ProyectoFormData {
    nombre: string;
    descripcion: string;
    patrocinador_id: number | null;
    fecha_finalizacion: string;
}

export interface FiltrosProyecto {
    buscar?: string | null;
    estado?: 'activo' | 'inactivo' | null;
}

export interface PermisosProyecto {
    crear: boolean;
    editar: boolean;
    cambiarEstado: boolean;
}

export interface ProyectosPaginados {
    data: Proyecto[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}
