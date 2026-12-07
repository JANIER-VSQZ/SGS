import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import type { CatalogoPaginado } from '@/types/Solicitudes/Catalogos/catalogo';

export default function CatalogoPagination({
    total,
    current_page,
    last_page,
    prev_page_url,
    next_page_url,
    etiqueta = 'Paginación del catálogo',
}: CatalogoPaginado<unknown> & { etiqueta?: string }) {
    return (
        <nav
            aria-label={etiqueta}
            className="flex flex-wrap items-center justify-between gap-3 border-t px-4 py-3 text-sm"
        >
            <p className="text-muted-foreground">
                {total} {total === 1 ? 'resultado' : 'resultados'}
                {total > 0 &&
                    current_page <= last_page &&
                    ` · Página ${current_page} de ${last_page}`}
            </p>
            <div className="flex gap-2">
                {prev_page_url && (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={prev_page_url} preserveScroll>
                            Anterior
                        </Link>
                    </Button>
                )}
                {next_page_url && (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={next_page_url} preserveScroll>
                            Siguiente
                        </Link>
                    </Button>
                )}
            </div>
        </nav>
    );
}
