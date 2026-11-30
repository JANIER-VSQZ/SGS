<x-organigrama::layout :title="$puesto->cargo->nombre">
    <x-organigrama::page-header :title="$puesto->cargo->nombre" :description="$puesto->departamento->nombre">
        <a class="button-secondary" href="{{ route('organigrama.puestos.index') }}">Ver puestos</a>
        @can('empleados.gestionar')
            <a class="button-secondary" href="{{ route('organigrama.estructura', ['puesto_id' => $puesto->id]) }}#organigrama-grafico">Ver en organigrama</a>
        @endcan
        <a class="button-primary" href="{{ route('organigrama.puestos.edit', $puesto) }}">Editar información</a>
        <a class="button-secondary" href="{{ route('organigrama.asignaciones.create', ['puesto_id' => $puesto->id]) }}">Asignar empleado</a>
        <a class="button-secondary" href="{{ route('organigrama.jerarquias.create', ['puesto_subordinado_id' => $puesto->id]) }}">Asignar superior</a>
        <a class="button-secondary" href="{{ route('organigrama.jerarquias.create', ['puesto_superior_id' => $puesto->id]) }}">Añadir subordinado</a>
        <x-organigrama::state-action :route="route('organigrama.puestos.estado', $puesto)" :state="$puesto->estado" :name="'el puesto de '.$puesto->cargo->nombre.' en '.$puesto->departamento->nombre" />
    </x-organigrama::page-header>

    <section class="panel p-5 sm:p-7" aria-label="Información del puesto">
        <dl class="grid gap-6 sm:grid-cols-3">
            <div><dt class="detail-label">Cargo</dt><dd class="detail-value"><a class="text-link" href="{{ route('organigrama.cargos.show', $puesto->cargo) }}">{{ $puesto->cargo->nombre }}</a></dd></div>
            <div><dt class="detail-label">Departamento</dt><dd class="detail-value"><a class="text-link" href="{{ route('organigrama.departamentos.show', $puesto->departamento) }}">{{ $puesto->departamento->nombre }}</a></dd></div>
            <div><dt class="detail-label">Estado</dt><dd class="mt-2"><x-organigrama::state-badge :state="$puesto->estado" /></dd></div>
            <div class="sm:col-span-3"><dt class="detail-label">Descripción</dt><dd class="detail-value whitespace-pre-wrap">{{ $puesto->descripcion ?? 'Sin descripción' }}</dd></div>
        </dl>
        <div class="mt-6 border-t border-border pt-5">
            <h2 class="text-sm font-semibold text-foreground">Ocupante actual</h2>
            @if($puesto->asignacionVigente)
                <div class="mt-3 flex items-center gap-3"><x-organigrama::avatar :empleado="$puesto->asignacionVigente->empleado" /><div><a class="text-link" href="{{ route('organigrama.empleados.show', $puesto->asignacionVigente->empleado) }}">{{ $puesto->asignacionVigente->empleado->nombre_completo }}</a><p class="mt-1 text-xs text-muted-foreground">Desde {{ $puesto->asignacionVigente->fecha_inicio->format('d/m/Y') }}{{ $puesto->asignacionVigente->es_principal ? ' · Puesto principal' : '' }}</p></div></div>
            @else
                <p class="mt-2 text-sm text-muted-foreground">{{ $puesto->estado->value === 'activo' ? 'Vacante' : 'Sin ocupante' }}</p>
            @endif
        </div>
    </section>

    <section class="mt-7" aria-labelledby="historial-titulo"><h2 id="historial-titulo" class="mb-4 text-lg font-semibold text-foreground">Historial de ocupantes</h2><div class="panel overflow-hidden"><x-organigrama::assignments-table :asignaciones="$historial" mostrar="empleado" />{{ $historial->links() }}</div></section>
    <section class="mt-7" aria-labelledby="superiores-titulo"><h2 id="superiores-titulo" class="mb-4 text-lg font-semibold text-foreground">Superiores vigentes</h2><div class="panel overflow-hidden"><x-organigrama::position-relations :relaciones="$superiores" direccion="superior" /></div></section>
    <section class="mt-7" aria-labelledby="subordinados-titulo"><h2 id="subordinados-titulo" class="mb-4 text-lg font-semibold text-foreground">Subordinados vigentes</h2><div class="panel overflow-hidden"><x-organigrama::position-relations :relaciones="$subordinados" direccion="subordinado" /></div></section>
    <p class="mt-4 text-xs leading-relaxed text-muted-foreground">Para desactivar el puesto, finaliza sus asignaciones y sus relaciones con subordinados, tanto vigentes como futuras. Puedes conservar sus relaciones con superiores. <a class="text-link" href="{{ route('organigrama.jerarquias.index', ['puesto_id' => $puesto->id, 'vigencia' => 'todas']) }}">Consultar todo el historial de relaciones.</a></p>
</x-organigrama::layout>
