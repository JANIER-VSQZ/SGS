<x-organigrama::layout title="Detalle de asignación">
    <x-organigrama::page-header title="Detalle de asignación" :description="$asignacion->empleado->nombre_completo.' · '.$asignacion->puesto->cargo->nombre">
        <a class="button-secondary" href="{{ route('organigrama.asignaciones.index') }}">Ver asignaciones</a><a class="button-primary" href="{{ route('organigrama.asignaciones.edit', $asignacion) }}">Editar fechas o designación</a>
    </x-organigrama::page-header>
    <section class="panel p-5 sm:p-7" aria-label="Datos de asignación">
        <dl class="grid gap-6 sm:grid-cols-3">
            <div><dt class="detail-label">Empleado</dt><dd class="detail-value"><a class="text-link" href="{{ route('organigrama.empleados.show', $asignacion->empleado) }}">{{ $asignacion->empleado->nombre_completo }}</a></dd></div>
            <div><dt class="detail-label">Puesto / cargo</dt><dd class="detail-value"><a class="text-link" href="{{ route('organigrama.puestos.show', $asignacion->puesto) }}">{{ $asignacion->puesto->cargo->nombre }}</a></dd></div>
            <div><dt class="detail-label">Departamento</dt><dd class="detail-value">{{ $asignacion->puesto->departamento->nombre }}</dd></div>
            <div><dt class="detail-label">Fecha de inicio</dt><dd class="detail-value">{{ $asignacion->fecha_inicio->format('d/m/Y') }}</dd></div>
            <div><dt class="detail-label">Finalización</dt><dd class="detail-value">{{ $asignacion->cerrada_en?->format('d/m/Y H:i') ?? $asignacion->fecha_fin?->format('d/m/Y') ?? 'Sin finalizar' }}</dd></div>
            <div><dt class="detail-label">Vigencia hoy</dt><dd class="mt-2"><x-organigrama::validity-badge :inicio="$asignacion->fecha_inicio" :fin="$asignacion->ultimoDiaVigente()" /></dd></div>
            <div><dt class="detail-label">Puesto principal</dt><dd class="detail-value">{{ $asignacion->es_principal ? 'Sí' : 'No' }}</dd></div>
        </dl>
    </section>
    <x-organigrama::finish-period :route="route('organigrama.asignaciones.finalizar', $asignacion)" :inicio="$asignacion->fecha_inicio" :fin="$asignacion->fecha_fin" :cerrada-en="$asignacion->cerrada_en" nombre="asignación" />
</x-organigrama::layout>
