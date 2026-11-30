<x-organigrama::layout title="Relaciones jerárquicas">
    <x-organigrama::page-header title="Relaciones jerárquicas" description="Supervisión directa, funcional y por proyecto entre puestos."><a class="button-primary" href="{{ route('organigrama.jerarquias.create') }}">Nueva relación <x-organigrama::icon name="arrow" class="size-4" /></a></x-organigrama::page-header>
    <form method="GET" action="{{ route('organigrama.jerarquias.index') }}" class="panel mb-6 p-5" aria-label="Filtros de relaciones">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"><x-organigrama::select name="puesto_id" label="Puesto relacionado" :options="$puestos" :value="$filtros['puesto_id'] ?? ''" /><x-organigrama::select name="tipo" label="Tipo de supervisión" :options="$tipos" :value="$filtros['tipo'] ?? ''" /><x-organigrama::validity-filters :filtros="$filtros" /></div>
        <div class="mt-4 flex gap-2"><button class="button-primary" type="submit">Consultar</button><a class="button-secondary" href="{{ route('organigrama.jerarquias.index') }}">Limpiar filtros</a></div>
    </form>
    <section class="panel overflow-hidden" aria-label="Relaciones registradas">
        <div class="border-b border-border px-5 py-4 text-sm text-muted-foreground">{{ $relaciones->total() }} relaciones encontradas</div>
        <div class="table-scroll" tabindex="0" aria-label="Listado de relaciones">
            <table class="data-table"><thead><tr><th scope="col">Superior</th><th scope="col">Subordinado</th><th scope="col">Supervisión</th><th scope="col">Período</th><th scope="col">Vigencia</th><th scope="col">Acciones</th></tr></thead>
                <tbody>@forelse($relaciones as $relacion)
                    <tr>
                        <td><a class="text-link" href="{{ route('organigrama.puestos.show', $relacion->superior) }}">{{ $relacion->superior->cargo->nombre }}</a><p class="mt-1 text-xs text-muted-foreground">{{ $relacion->superior->departamento->nombre }}</p></td>
                        <td><a class="text-link" href="{{ route('organigrama.puestos.show', $relacion->subordinado) }}">{{ $relacion->subordinado->cargo->nombre }}</a><p class="mt-1 text-xs text-muted-foreground">{{ $relacion->subordinado->departamento->nombre }}</p></td>
                        <td>{{ $relacion->tipo->etiqueta() }}</td>
                        <td class="whitespace-nowrap">{{ $relacion->fecha_inicio->format('d/m/Y') }}<span class="block text-xs text-muted-foreground">Hasta {{ $relacion->cerrada_en?->format('d/m/Y H:i') ?? $relacion->fecha_fin?->format('d/m/Y') ?? 'sin finalizar' }}</span></td>
                        <td><x-organigrama::validity-badge :inicio="$relacion->fecha_inicio" :fin="$relacion->ultimoDiaVigente()" :fecha="$filtros['fecha'] ?? null" /></td>
                        <td><div class="flex gap-3"><a class="text-link" href="{{ route('organigrama.jerarquias.show', $relacion) }}">Ver</a><a class="text-link" href="{{ route('organigrama.jerarquias.edit', $relacion) }}">Editar</a></div></td>
                    </tr>
                @empty<tr><td colspan="6"><x-organigrama::empty-state icon="relations" title="No hay relaciones para mostrar">Registra una relación o consulta otro período del historial.</x-organigrama::empty-state></td></tr>@endforelse</tbody>
            </table>
        </div>
        {{ $relaciones->links() }}
    </section>
</x-organigrama::layout>
