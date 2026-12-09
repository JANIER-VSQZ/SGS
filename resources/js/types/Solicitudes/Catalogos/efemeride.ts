import type { PaginaConEnlaces } from '@/types/paginacion';
import type { FiltrosCatalogo } from './catalogo';
import type { Proyecto } from './proyecto';

export type ProyectoParaEfemeride = Pick<Proyecto, 'id' | 'nombre' | 'activo'>;

export interface Efemeride {
    id: number;
    nombre: string;
    descripcion: string | null;
    fecha: string | null;
    dia: number | null;
    mes: number | null;
    dias_anticipacion: number;
    proyecto_id: number | null;
    proyecto: Pick<Proyecto, 'id' | 'nombre'> | null;
    es_recurrente: boolean;
    activo: boolean;
}

export type EfemeridesPaginadas = PaginaConEnlaces<Efemeride>;

export interface FiltrosEfemeride extends FiltrosCatalogo {
    recurrencia?: 'anual' | 'unica' | null;
}

export const meses = [
    'Enero',
    'Febrero',
    'Marzo',
    'Abril',
    'Mayo',
    'Junio',
    'Julio',
    'Agosto',
    'Septiembre',
    'Octubre',
    'Noviembre',
    'Diciembre',
];
