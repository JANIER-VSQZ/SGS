@props(['relaciones', 'direccion'])
<div class="table-scroll" tabindex="0" aria-label="Relaciones vigentes">
    <table class="data-table">
        <thead><tr><th scope="col">Puesto / cargo</th><th scope="col">Departamento</th><th scope="col">Supervisión</th><th scope="col">Desde</th><th scope="col">Hasta</th><th scope="col">Gestión</th></tr></thead>
        <tbody>
            @forelse($relaciones as $relacion)
                @php($otro = $relacion->{$direccion})
                <tr>
                    <td><a class="text-link" href="{{ route('organigrama.puestos.show', $otro) }}">{{ $otro->cargo->nombre }}</a></td>
                    <td>{{ $otro->departamento->nombre }}</td>
                    <td>{{ $relacion->tipo->etiqueta() }}</td>
                    <td>{{ $relacion->fecha_inicio->format('d/m/Y') }}</td>
                    <td>{{ $relacion->fecha_fin?->format('d/m/Y') ?? 'Sin finalizar' }}</td>
                    <td><a class="text-link" href="{{ route('organigrama.jerarquias.show', $relacion) }}">Ver relación</a></td>
                </tr>
            @empty
                <tr><td colspan="6"><x-organigrama::empty-state icon="relations" title="Sin relaciones vigentes">No hay puestos asociados mediante esta relación a la fecha de hoy.</x-organigrama::empty-state></td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $relaciones->links() }}
