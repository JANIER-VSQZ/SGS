<x-organigrama::layout :title="$empleado->nombre_completo">
    <x-organigrama::page-header :title="$empleado->nombre_completo">
        <a class="button-secondary" href="{{ route('organigrama.empleados.index') }}">Ver empleados</a>
        <a class="button-primary" href="{{ route('organigrama.empleados.edit', $empleado) }}">Editar información</a>
        <a class="button-secondary" href="{{ route('organigrama.asignaciones.create', ['empleado_id' => $empleado->id]) }}">Asignar puesto</a>
        <x-organigrama::state-action :route="route('organigrama.empleados.estado', $empleado)" :state="$empleado->estado" :name="$empleado->nombre_completo" />
    </x-organigrama::page-header>

    <section class="panel p-5 sm:p-7" aria-labelledby="perfil-titulo">
        <div class="mb-6 flex items-center gap-4"><x-organigrama::avatar :empleado="$empleado" class="size-20 text-xl" /><div><h2 id="perfil-titulo" class="mb-2 text-lg font-semibold text-foreground">Información personal</h2><x-organigrama::state-badge :state="$empleado->estado" /></div></div>
        <dl class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="detail-label">Fecha de nacimiento</dt><dd class="detail-value">{{ $empleado->fecha_nacimiento?->format('d/m/Y') ?? 'No registrada' }}</dd></div>
            <div><dt class="detail-label">Fecha de ingreso</dt><dd class="detail-value">{{ $empleado->fecha_ingreso?->format('d/m/Y') ?? 'No registrada' }}</dd></div>
            <div><dt class="detail-label">Tipo de vinculación</dt><dd class="detail-value">{{ $empleado->tipoVinculacion?->nombre ?? 'No especificado' }}</dd></div>
            <div><dt class="detail-label">Departamento geográfico</dt><dd class="detail-value">{{ $empleado->municipioResidencia?->departamentoGeografico?->nombre ?? 'No especificado' }}</dd></div>
            <div><dt class="detail-label">Municipio de residencia</dt><dd class="detail-value">{{ $empleado->municipioResidencia?->nombre ?? 'No especificado' }}</dd></div>
            <div><dt class="detail-label">Sede</dt><dd class="detail-value">{{ $empleado->sede?->nombre ?? 'No especificada' }}</dd></div>
            @if($empleado->sede)
                <div><dt class="detail-label">Ubicación de la sede</dt><dd class="detail-value">{{ $empleado->sede->municipio->nombre }}, {{ $empleado->sede->municipio->departamentoGeografico->nombre }}{{ $empleado->sede->direccion ? ' · '.$empleado->sede->direccion : '' }}</dd></div>
            @endif
            <div class="sm:col-span-2 lg:col-span-3"><dt class="detail-label">Observaciones generales</dt><dd class="detail-value whitespace-pre-wrap">{{ $empleado->observaciones ?? 'Sin observaciones' }}</dd></div>
        </dl>
    </section>

    <section class="panel mt-7 p-5 sm:p-6" aria-labelledby="proyectos-titulo">
        <h2 id="proyectos-titulo" class="mb-4 text-lg font-semibold text-foreground">Proyectos</h2>
        <ul class="space-y-3">
            @forelse($empleado->proyectos as $proyecto)
                <li class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3 last:border-0 last:pb-0">
                    <span class="detail-value">{{ $proyecto->nombre }}</span>
                    @unless($proyecto->activo)
                        <span class="text-xs text-muted-foreground">Inactivo</span>
                    @endunless
                </li>
            @empty
                <li class="text-sm text-muted-foreground">No hay proyectos asignados.</li>
            @endforelse
        </ul>
    </section>

    <div class="mt-7 grid gap-7 lg:grid-cols-2">
        <section class="panel p-5 sm:p-6" aria-labelledby="correos-titulo">
            <h2 id="correos-titulo" class="mb-4 text-lg font-semibold text-foreground">Correos electrónicos</h2>
            <ul class="space-y-3">
                @forelse($empleado->correos->sortByDesc('es_principal') as $correo)
                    <li class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3 last:border-0 last:pb-0">
                        <a class="break-all text-link" href="mailto:{{ $correo->correo }}">{{ $correo->correo }}</a>
                        <span class="text-xs text-muted-foreground">{{ ucfirst($correo->tipo) }}{{ $correo->es_principal ? ' · Principal' : '' }}</span>
                    </li>
                @empty<li class="text-sm text-muted-foreground">No hay correos registrados.</li>@endforelse
            </ul>
        </section>

        <section class="panel p-5 sm:p-6" aria-labelledby="telefonos-titulo">
            <h2 id="telefonos-titulo" class="mb-4 text-lg font-semibold text-foreground">Teléfonos</h2>
            <ul class="space-y-3">
                @forelse($empleado->telefonos->sortByDesc('es_principal') as $telefono)
                    <li class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3 last:border-0 last:pb-0">
                        <a class="text-link" href="tel:{{ preg_replace('/[^+0-9]/', '', $telefono->numero) }}">{{ $telefono->numero }}</a>
                        @if($telefono->es_principal)<span class="text-xs text-muted-foreground">Principal</span>@endif
                    </li>
                @empty<li class="text-sm text-muted-foreground">No hay teléfonos registrados.</li>@endforelse
            </ul>
        </section>
    </div>

    <section class="mt-7" aria-labelledby="emergencia-titulo">
        <h2 id="emergencia-titulo" class="mb-4 text-lg font-semibold text-foreground">Contactos de emergencia</h2>
        <div class="grid gap-4 md:grid-cols-2">
            @forelse($empleado->contactosEmergencia as $contacto)
                <article class="panel p-5">
                    <p class="mb-4 text-xs font-semibold uppercase tracking-wide text-muted-foreground">Prioridad {{ $contacto->prioridad }}</p>
                    <h3 class="text-base font-semibold text-foreground">{{ $contacto->nombres }} {{ $contacto->apellidos }}</h3>
                    <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div><dt class="detail-label">Parentesco</dt><dd class="detail-value">{{ $contacto->parentesco->nombre }}</dd></div>
                        <div>
                            <dt class="detail-label">Teléfonos</dt>
                            <dd class="detail-value">
                                @if($contacto->telefonos->isEmpty())
                                    Sin teléfonos registrados
                                @else
                                    <ul class="space-y-1">
                                        @foreach($contacto->telefonos as $telefono)
                                            <li>
                                                <a class="text-link" href="tel:{{ preg_replace('/[^+0-9]/', '', $telefono->numero) }}">{{ $telefono->numero }}</a>
                                                @if($telefono->es_principal)<span class="text-xs text-muted-foreground">· Principal</span>@endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </dd>
                        </div>
                        <div class="sm:col-span-2"><dt class="detail-label">Residencia</dt><dd class="detail-value">{{ $contacto->municipioResidencia->nombre }}, {{ $contacto->municipioResidencia->departamentoGeografico->nombre }}</dd></div>
                        @if($contacto->observaciones)<div class="sm:col-span-2"><dt class="detail-label">Observaciones</dt><dd class="detail-value whitespace-pre-wrap">{{ $contacto->observaciones }}</dd></div>@endif
                    </dl>
                </article>
            @empty
                <div class="panel p-5 text-sm text-muted-foreground">No hay contactos de emergencia registrados.</div>
            @endforelse
        </div>
    </section>

    <section class="mt-7" aria-labelledby="puestos-vigentes">
        <h2 id="puestos-vigentes" class="mb-4 text-lg font-semibold text-foreground">Puestos vigentes</h2>
        <div class="panel overflow-hidden"><x-organigrama::assignments-table :asignaciones="$empleado->asignacionesVigentes" /></div>
    </section>
    @if($superiores->isNotEmpty() || $subordinados->isNotEmpty())
        <section class="panel mt-7 p-5 sm:p-6" aria-labelledby="supervision-titulo">
            <h2 id="supervision-titulo" class="mb-4 text-lg font-semibold text-foreground">Relaciones de supervisión</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach(['Superiores' => $superiores, 'Subordinados' => $subordinados] as $titulo => $personas)
                    @if($personas->isNotEmpty())
                        <div>
                            <h3 class="detail-label">{{ $titulo }}</h3>
                            <ul class="mt-2 space-y-2">
                                @foreach($personas as $persona)
                                    <li><a class="text-link" href="{{ route('organigrama.empleados.show', $persona) }}">{{ $persona->nombre_completo }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </div>
        </section>
    @endif
    <section class="mt-7" aria-labelledby="historial-titulo">
        <h2 id="historial-titulo" class="mb-4 text-lg font-semibold text-foreground">Historial de asignaciones</h2>
        <div class="panel overflow-hidden"><x-organigrama::assignments-table :asignaciones="$historial" />{{ $historial->links() }}</div>
    </section>
    <p class="mt-4 text-xs leading-relaxed text-muted-foreground">Para desactivar al empleado se deben finalizar primero sus asignaciones vigentes o futuras.</p>
</x-organigrama::layout>
