import type { PaginaConEnlaces, RangoPagina } from '@/types/paginacion';
import type { FiltrosCatalogo, PermisosCatalogo } from './catalogo';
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

export type FiltrosProyecto = FiltrosCatalogo;
export type PermisosProyecto = PermisosCatalogo;

export type ProyectosPaginados = PaginaConEnlaces<Proyecto> &
    RangoPagina & { per_page: number };
