<x-organigrama::layout title="Asignaciones">
    <x-organigrama::page-header title="Asignaciones" description="Ocupantes, períodos y puestos principales de cada empleado.">
        <a class="button-primary" href="{{ route('organigrama.asignaciones.create') }}">Nueva asignación <x-organigrama::icon name="arrow" class="size-4" /></a>
    </x-organigrama::page-header>
    <form method="GET" action="{{ route('organigrama.asignaciones.index') }}" class="panel mb-6 p-5" aria-label="Filtros de asignaciones">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-organigrama::select name="empleado_id" label="Empleado" :options="$empleados" :value="$filtros['empleado_id'] ?? ''" />
            <x-organigrama::select name="puesto_id" label="Puesto" :options="$puestos" :value="$filtros['puesto_id'] ?? ''" />
            <x-organigrama::validity-filters :filtros="$filtros" />
        </div>
        <div class="mt-4 flex gap-2"><button type="submit" class="button-primary">Consultar</button><a class="button-secondary" href="{{ route('organigrama.asignaciones.index') }}">Limpiar filtros</a></div>
    </form>
    <section class="panel overflow-hidden" aria-label="Asignaciones registradas">
        <div class="border-b border-border px-5 py-4 text-sm text-muted-foreground">{{ $asignaciones->total() }} asignaciones encontradas</div>
        <div class="table-scroll" tabindex="0" aria-label="Listado de asignaciones">
            <table class="data-table">
                <thead><tr><th scope="col">Empleado</th><th scope="col">Puesto / departamento</th><th scope="col">Período</th><th scope="col">Principal</th><th scope="col">Vigencia</th><th scope="col">Acciones</th></tr></thead>
                <tbody>
                    @forelse($asignaciones as $asignacion)
                        <tr>
                            <td><a class="text-link" href="{{ route('organigrama.empleados.show', $asignacion->empleado) }}">{{ $asignacion->empleado->nombre_completo }}</a></td>
                            <td><a class="text-link" href="{{ route('organigrama.puestos.show', $asignacion->puesto) }}">{{ $asignacion->puesto->cargo->nombre }}</a><p class="mt-1 text-xs text-muted-foreground">{{ $asignacion->puesto->departamento->nombre }}</p></td>
                            <td class="whitespace-nowrap">{{ $asignacion->fecha_inicio->format('d/m/Y') }}<span class="block text-xs text-muted-foreground">Hasta {{ $asignacion->cerrada_en?->format('d/m/Y H:i') ?? $asignacion->fecha_fin?->format('d/m/Y') ?? 'sin finalizar' }}</span></td>
                            <td>{{ $asignacion->es_principal ? 'Sí' : 'No' }}</td>
                            <td><x-organigrama::validity-badge :inicio="$asignacion->fecha_inicio" :fin="$asignacion->ultimoDiaVigente()" :fecha="$filtros['fecha'] ?? null" /></td>
                            <td><div class="flex gap-3"><a class="text-link" href="{{ route('organigrama.asignaciones.show', $asignacion) }}">Ver</a><a class="text-link" href="{{ route('organigrama.asignaciones.edit', $asignacion) }}">Editar</a></div></td>
                        </tr>
                    @empty<tr><td colspan="6"><x-organigrama::empty-state icon="assignment" title="No hay asignaciones para mostrar">Registra una asignación o consulta otro período del historial.</x-organigrama::empty-state></td></tr>@endforelse
                </tbody>
            </table>
        </div>
        {{ $asignaciones->links() }}
    </section>
</x-organigrama::layout>
