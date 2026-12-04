import type { ReactNode } from 'react';
import type { RouteDefinition } from '@/wayfinder';

export interface RegistroCatalogo {
    id: number;
    nombre: string | null;
    activo: boolean;
}

export interface CatalogoPaginado<T> {
    data: T[];
    total: number;
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface PermisosCatalogo {
    crear: boolean;
    editar: boolean;
    cambiarEstado: boolean;
}

export interface FiltrosCatalogo {
    buscar?: string | null;
    estado?: 'activo' | 'inactivo' | null;
}

export interface CatalogoProps<
    T,
    Filtros extends FiltrosCatalogo = FiltrosCatalogo,
> {
    registros: CatalogoPaginado<T>;
    filtros: Filtros;
    permisos: PermisosCatalogo;
}

export interface ColumnaCatalogo<T> {
    titulo: string;
    contenido: (registro: T) => ReactNode;
}

export interface RutasCatalogo {
    index: () => RouteDefinition<'get'>;
    store: () => RouteDefinition<'post'>;
    update: (id: number) => RouteDefinition<'put'>;
    estado: (id: number) => RouteDefinition<'patch'>;
}

export interface PropsDialogoCatalogo {
    onClose: () => void;
    onCloseAutoFocus: (event: Event) => void;
}

export interface OpcionCatalogo {
    valor: string;
    texto: string;
}

export interface CampoCatalogo<T> {
    nombre: Extract<keyof T, string>;
    etiqueta: string;
    maxLength: number;
    tipo?: 'textarea';
}

export const etiquetaRegistro = (registro: RegistroCatalogo): string =>
    registro.nombre ?? `Registro #${registro.id}`;
