export interface Pagina<T> {
    data: T[];
    total: number;
    current_page: number;
    last_page: number;
}

export interface PaginaConEnlaces<T> extends Pagina<T> {
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface RangoPagina {
    from: number | null;
    to: number | null;
}
