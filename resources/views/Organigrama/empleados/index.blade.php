<x-organigrama::layout title="Empleados">
    <x-organigrama::page-header title="Empleados" description="Consulta y administra los datos de las personas de tu institución.">
        <a class="button-primary" href="{{ route('organigrama.empleados.create') }}">Registrar empleado <x-organigrama::icon name="arrow" class="size-4" /></a>
    </x-organigrama::page-header>

    <form method="GET" action="{{ route('organigrama.empleados.index') }}" class="panel mb-6 p-5" aria-label="Filtros de empleados">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-organigrama::input name="q" label="Buscar por nombre" :value="$filtros['q'] ?? ''" placeholder="Nombres o apellidos" maxlength="120" />
            <x-organigrama::select name="estado" label="Estado" :options="['activo' => 'Activo', 'inactivo' => 'Inactivo']" :value="$filtros['estado'] ?? ''" />
            <x-organigrama::select name="departamento_id" label="Departamento vigente" :options="$departamentos" :value="$filtros['departamento_id'] ?? ''" />
            <x-organigrama::select name="puesto_id" label="Puesto vigente" :options="$puestos" :value="$filtros['puesto_id'] ?? ''" />
        </div>
        <div class="mt-4 flex gap-2"><button type="submit" class="button-primary">Buscar</button><a href="{{ route('organigrama.empleados.index') }}" class="button-secondary">Limpiar filtros</a></div>
    </form>

    <section class="panel overflow-hidden" aria-label="Empleados registrados">
        <div class="border-b border-border px-5 py-4 text-sm text-muted-foreground">{{ $empleados->total() }} empleados encontrados</div>
        <div class="table-scroll" tabindex="0" aria-label="Listado de empleados">
            <table class="data-table">
                <thead><tr><th scope="col">Empleado</th><th scope="col">Puestos vigentes</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
                <tbody>
                    @forelse($empleados as $empleado)
                        <tr>
                            <td><div class="flex items-center gap-3"><x-organigrama::avatar :empleado="$empleado" /><div><a class="text-link" href="{{ route('organigrama.empleados.show', $empleado) }}">{{ $empleado->nombre_completo }}</a><p class="mt-1 break-all text-xs text-muted-foreground">{{ $empleado->correos->first()?->correo ?? 'Sin correo registrado' }}</p></div></div></td>
                            <td>
                                @forelse($empleado->asignacionesVigentes as $asignacion)
                                    <p class="mb-1"><a class="text-link" href="{{ route('organigrama.puestos.show', $asignacion->puesto) }}">{{ $asignacion->puesto->cargo->nombre }}</a><span class="block text-xs text-muted-foreground">{{ $asignacion->puesto->departamento->nombre }}{{ $asignacion->es_principal ? ' · Principal' : '' }}</span></p>
                                @empty<span class="text-muted-foreground">Sin puesto vigente</span>@endforelse
                            </td>
                            <td><x-organigrama::state-badge :state="$empleado->estado" /></td>
                            <td><div class="flex gap-3"><a class="text-link" href="{{ route('organigrama.empleados.show', $empleado) }}">Ver</a><a class="text-link" href="{{ route('organigrama.empleados.edit', $empleado) }}">Editar</a></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-organigrama::empty-state icon="people" title="No hay empleados para mostrar">Registra un empleado o ajusta los filtros para encontrarlo.</x-organigrama::empty-state></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $empleados->links() }}
    </section>
</x-organigrama::layout>
