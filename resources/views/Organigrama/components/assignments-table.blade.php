@props(['asignaciones', 'mostrar' => 'puesto'])
<div class="table-scroll" tabindex="0" aria-label="Asignaciones de puestos">
    <table class="data-table">
        <thead><tr><th scope="col">{{ $mostrar === 'puesto' ? 'Puesto / departamento' : 'Empleado' }}</th><th scope="col">Inicio</th><th scope="col">Finalización</th><th scope="col">Tipo</th><th scope="col">Vigencia</th><th scope="col">Gestión</th></tr></thead>
        <tbody>
            @forelse($asignaciones as $asignacion)
                <tr>
                    <td>
                        @if($mostrar === 'puesto')
                            <a class="text-link" href="{{ route('organigrama.puestos.show', $asignacion->puesto) }}">{{ $asignacion->puesto->cargo->nombre }}</a>
                            <p class="mt-1 text-muted-foreground">{{ $asignacion->puesto->departamento->nombre }}</p>
                        @else
                            <a class="text-link" href="{{ route('organigrama.empleados.show', $asignacion->empleado) }}">{{ $asignacion->empleado->nombre_completo }}</a>
                        @endif
                    </td>
                    <td>{{ $asignacion->fecha_inicio->format('d/m/Y') }}</td>
                    <td>{{ $asignacion->cerrada_en?->format('d/m/Y H:i') ?? $asignacion->fecha_fin?->format('d/m/Y') ?? 'Sin finalizar' }}</td>
                    <td>{{ $asignacion->es_principal ? 'Principal' : 'Adicional' }}</td>
                    <td><x-organigrama::validity-badge :inicio="$asignacion->fecha_inicio" :fin="$asignacion->ultimoDiaVigente()" /></td>
                    <td><a class="text-link" href="{{ route('organigrama.asignaciones.show', $asignacion) }}">Ver asignación</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-organigrama::empty-state icon="assignment" title="Sin asignaciones">Las asignaciones registradas aparecerán aquí.</x-organigrama::empty-state></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
