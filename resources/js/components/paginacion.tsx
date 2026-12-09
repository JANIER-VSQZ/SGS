import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { PaginaConEnlaces } from '@/types/paginacion';

type Enlaces = Pick<
    PaginaConEnlaces<unknown>,
    'prev_page_url' | 'next_page_url'
>;

export function EnlacesPaginacion({
    prev_page_url,
    next_page_url,
    compacto = false,
    conservarDesplazamiento,
}: Enlaces & {
    compacto?: boolean;
    conservarDesplazamiento?: boolean;
}) {
    return (
        <>
            {prev_page_url && (
                <Button
                    variant="outline"
                    size={compacto ? 'sm' : 'default'}
                    asChild
                >
                    <Link
                        href={prev_page_url}
                        preserveScroll={conservarDesplazamiento}
                    >
                        Anterior
                    </Link>
                </Button>
            )}
            {next_page_url && (
                <Button
                    variant="outline"
                    size={compacto ? 'sm' : 'default'}
                    asChild
                >
                    <Link
                        href={next_page_url}
                        preserveScroll={conservarDesplazamiento}
                    >
                        Siguiente
                    </Link>
                </Button>
            )}
        </>
    );
}

const clasePaginacion =
    'flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3';

export function PaginacionResultados({
    total,
    current_page,
    last_page,
    etiqueta,
    prev_page_url,
    next_page_url,
}: Omit<PaginaConEnlaces<unknown>, 'data'> & { etiqueta: string }) {
    return (
        <nav aria-label={etiqueta} className={clasePaginacion + ' text-sm'}>
            <p className="text-muted-foreground">
                {total} {total === 1 ? 'resultado' : 'resultados'}
                {total > 0 &&
                    current_page <= last_page &&
                    ` · Página ${current_page} de ${last_page}`}
            </p>
            <div className="flex gap-2">
                <EnlacesPaginacion
                    prev_page_url={prev_page_url}
                    next_page_url={next_page_url}
                    compacto
                    conservarDesplazamiento
                />
            </div>
        </nav>
    );
}

type DestinoPagina = InertiaLinkProps['href'];

export function PaginacionRango({
    desde,
    hasta,
    total,
    pagina,
    ultima,
    anterior,
    siguiente,
}: {
    desde: number | null;
    hasta: number | null;
    total: number;
    pagina: number;
    ultima: number;
    anterior?: DestinoPagina | null;
    siguiente?: DestinoPagina | null;
}) {
    if (total === 0) {
        return null;
    }

    return (
        <nav aria-label="Paginación" className={clasePaginacion}>
            <p className="text-sm text-muted-foreground">
                {desde}–{hasta} de {total}
            </p>
            <div className="flex items-center gap-2">
                {anterior && (
                    <Button variant="outline" size="icon" asChild>
                        <Link
                            href={anterior}
                            aria-label="Página anterior"
                            preserveScroll
                        >
                            <ChevronLeft />
                        </Link>
                    </Button>
                )}
                <span className="text-sm" aria-current="page">
                    Página {pagina} de {ultima}
                </span>
                {siguiente && (
                    <Button variant="outline" size="icon" asChild>
                        <Link
                            href={siguiente}
                            aria-label="Página siguiente"
                            preserveScroll
                        >
                            <ChevronRight />
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}
