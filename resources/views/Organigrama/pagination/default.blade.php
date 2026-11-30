@if($paginator->hasPages())
    <nav class="flex flex-wrap items-center justify-between gap-3 border-t border-border px-5 py-4" aria-label="Paginación">
        <p class="text-xs text-muted-foreground">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} de {{ $paginator->total() }} registros</p>
        <div class="flex items-center gap-2 text-sm">
            @if($paginator->onFirstPage())<span class="rounded-lg border border-border px-3 py-2 text-muted-foreground">Anterior</span>
            @else<a class="button-secondary" href="{{ $paginator->previousPageUrl() }}" rel="prev">Anterior</a>@endif
            <span class="hidden text-muted-foreground sm:inline">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
            @if($paginator->hasMorePages())<a class="button-secondary" href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente</a>
            @else<span class="rounded-lg border border-border px-3 py-2 text-muted-foreground">Siguiente</span>@endif
        </div>
    </nav>
@endif
