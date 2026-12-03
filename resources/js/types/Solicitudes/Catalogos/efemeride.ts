import type { Proyecto } from './proyecto';

export type ProyectoParaEfemeride = Pick<Proyecto, 'id' | 'nombre' | 'activo'>;

export interface Efemeride {
    id: number;
    nombre: string;
    descripcion: string | null;
    fecha: string;
    proyecto_id: number | null;
    proyecto: Pick<Proyecto, 'id' | 'nombre'> | null;
    es_recurrente: boolean;
    activo: boolean;
}

export interface EfemeridesPaginadas {
    data: Efemeride[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface FiltrosEfemeride {
    buscar?: string | null;
    estado?: 'activo' | 'inactivo' | null;
}

export interface PermisosEfemeride {
    crear: boolean;
    editar: boolean;
    cambiarEstado: boolean;
}
