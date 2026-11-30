<x-organigrama::layout title="Detalle de relación">
    <x-organigrama::page-header :title="$relacion->tipo->etiqueta()" :description="$relacion->superior->cargo->nombre.' → '.$relacion->subordinado->cargo->nombre"><a class="button-secondary" href="{{ route('organigrama.jerarquias.index') }}">Ver relaciones</a><a class="button-primary" href="{{ route('organigrama.jerarquias.edit', $relacion) }}">Editar relación</a></x-organigrama::page-header>
    <section class="panel p-5 sm:p-7" aria-label="Datos de relación">
        <dl class="grid gap-6 sm:grid-cols-3">
            @foreach(['superior' => 'Puesto superior', 'subordinado' => 'Puesto subordinado'] as $campo => $label)
                <div><dt class="detail-label">{{ $label }}</dt><dd class="detail-value"><a class="text-link" href="{{ route('organigrama.puestos.show', $relacion->{$campo}) }}">{{ $relacion->{$campo}->cargo->nombre }}</a><p class="mt-1 text-xs text-muted-foreground">{{ $relacion->{$campo}->departamento->nombre }}</p></dd></div>
            @endforeach
            <div><dt class="detail-label">Supervisión</dt><dd class="detail-value">{{ $relacion->tipo->etiqueta() }}</dd></div>
            <div><dt class="detail-label">Fecha de inicio</dt><dd class="detail-value">{{ $relacion->fecha_inicio->format('d/m/Y') }}</dd></div>
            <div><dt class="detail-label">Finalización</dt><dd class="detail-value">{{ $relacion->cerrada_en?->format('d/m/Y H:i') ?? $relacion->fecha_fin?->format('d/m/Y') ?? 'Sin finalizar' }}</dd></div>
            <div><dt class="detail-label">Vigencia hoy</dt><dd class="mt-2"><x-organigrama::validity-badge :inicio="$relacion->fecha_inicio" :fin="$relacion->ultimoDiaVigente()" /></dd></div>
        </dl>
        <a class="text-link mt-6 inline-block text-sm" href="{{ route('organigrama.jerarquias.index', ['puesto_id' => $relacion->puesto_subordinado_id, 'vigencia' => 'todas']) }}">Consultar historial del puesto subordinado</a>
    </section>
    <x-organigrama::finish-period :route="route('organigrama.jerarquias.finalizar', $relacion)" :inicio="$relacion->fecha_inicio" :fin="$relacion->fecha_fin" :cerrada-en="$relacion->cerrada_en" nombre="relación" />
</x-organigrama::layout>
