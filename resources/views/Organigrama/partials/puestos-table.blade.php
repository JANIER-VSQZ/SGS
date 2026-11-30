<div class="table-scroll" tabindex="0" aria-label="Listado de puestos">
    <table class="data-table">
        <thead><tr><th scope="col">Puesto / cargo</th><th scope="col">Departamento</th><th scope="col">Ocupante actual</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
        <tbody>
            @forelse($puestos as $puesto)
                <tr>
                    <td><a class="text-link" href="{{ route('organigrama.puestos.show', $puesto) }}">{{ $puesto->cargo->nombre }}</a></td>
                    <td><a href="{{ route('organigrama.departamentos.show', $puesto->departamento) }}" class="text-link">{{ $puesto->departamento->nombre }}</a></td>
                    <td>
                        @if($puesto->asignacionVigente)<a class="text-link" href="{{ route('organigrama.empleados.show', $puesto->asignacionVigente->empleado) }}">{{ $puesto->asignacionVigente->empleado->nombre_completo }}</a>
                        @else<span class="text-muted-foreground">{{ $puesto->estado->value === 'activo' ? 'Vacante' : 'Sin ocupante' }}</span>@endif
                    </td>
                    <td><x-organigrama::state-badge :state="$puesto->estado" /></td>
                    <td><div class="flex gap-3"><a class="text-link" href="{{ route('organigrama.puestos.show', $puesto) }}">Ver</a><a class="text-link" href="{{ route('organigrama.puestos.edit', $puesto) }}">Editar</a></div></td>
                </tr>
            @empty
                <tr><td colspan="5"><x-organigrama::empty-state icon="position" title="No hay puestos para mostrar">Registre un puesto o ajuste los filtros de búsqueda.</x-organigrama::empty-state></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $puestos->links() }}
