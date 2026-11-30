<x-organigrama::layout title="Cumpleaños y aniversarios">
    <div class="calendar-page-header">
        <div class="relative z-10 flex items-start gap-4">
            <span class="calendar-header-icon"><x-organigrama::icon name="cake" class="size-6" /></span>
            <div><h1 class="text-2xl font-bold tracking-tight text-foreground">Calendario de cumpleaños y aniversarios</h1><p class="mt-1.5 text-sm leading-relaxed text-muted-foreground">Cada fecha es una oportunidad para celebrar a nuestro equipo.</p></div>
        </div>
        <a class="button-secondary relative z-10 shrink-0" href="{{ route('organigrama.empleados.index') }}"><x-organigrama::icon name="people" class="size-4" />Ver empleados</a>
    </div>

    <section data-calendario aria-label="Calendario y exportaciones">
        <div class="calendar-controls">
            <details class="panel p-4" @if($datos['vista'] === 'anual') open @endif>
                <summary class="calendar-control-summary"><x-organigrama::icon name="filter" class="size-4" /><span>Filtros del calendario</span><span class="calendar-control-hint">{{ $datos['anio'] }} · {{ $datos['departamento']['nombre'] ?? 'Todos los departamentos' }}</span></summary>
                <form method="GET" action="{{ route('organigrama.cumpleanos.index') }}" class="mt-4" aria-label="Filtros del calendario">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-organigrama::input name="anio" type="number" label="Año" :value="$datos['anio']" min="1900" max="2100" required />
                        <x-organigrama::select name="mes" label="Mes" :options="\App\Services\Organigrama\CumpleanosService::MESES" :value="$datos['mes']" required placeholder="Seleccione un mes" />
                        <x-organigrama::select name="vista" label="Vista" :options="['mensual' => 'Mensual', 'anual' => 'Anual']" :value="$datos['vista']" required placeholder="Seleccione una vista" />
                        <x-organigrama::select name="departamento_id" label="Departamento" :options="$departamentos" :value="$datos['departamento']['id'] ?? ''" placeholder="Todos los departamentos" />
                        <div class="flex items-end gap-2 pb-1"><button type="submit" class="button-primary">Consultar</button><a class="button-secondary" href="{{ route('organigrama.cumpleanos.index') }}">Hoy</a></div>
                    </div>
                </form>
            </details>

            <details class="panel p-4">
                <summary class="calendar-control-summary"><x-organigrama::icon name="download" class="size-4" /><span>Descargar calendario PDF</span></summary>
                <div class="mt-4 flex flex-wrap items-end gap-3">
                    <button type="button" class="button-secondary" data-calendar-export="mensual" data-url="{{ route('organigrama.cumpleanos.datos', ['anio' => $datos['anio'], 'mes' => $datos['mes'], 'vista' => 'mensual', 'departamento_id' => $datos['departamento']['id'] ?? null]) }}">PDF mensual</button>
                    <div class="flex flex-wrap items-end gap-2">
                        <div>
                            <label class="form-label" for="calendario-pdf-distribucion">Distribución del PDF anual</label>
                            <select id="calendario-pdf-distribucion" class="form-input" data-calendar-pdf-layout>
                                <option value="mes_por_pagina">Un mes por página</option>
                                <option value="una_pagina">Todos los meses en una página</option>
                            </select>
                        </div>
                        <button type="button" class="button-secondary" data-calendar-export="anual" data-url="{{ route('organigrama.cumpleanos.datos', ['anio' => $datos['anio'], 'mes' => $datos['mes'], 'vista' => 'anual', 'departamento_id' => $datos['departamento']['id'] ?? null]) }}">PDF anual</button>
                    </div>
                </div>
            </details>
        </div>
        @if($datos['vista'] === 'anual')
            <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    @if($anterior)<a class="calendar-nav-button" href="{{ $anterior }}" aria-label="Período anterior"><x-organigrama::icon name="arrow" class="size-4 rotate-180" /></a>@endif
                    <h2 class="text-lg font-bold text-foreground">Año {{ $datos['anio'] }}</h2>
                    @if($siguiente)<a class="calendar-nav-button" href="{{ $siguiente }}" aria-label="Período siguiente"><x-organigrama::icon name="arrow" class="size-4" /></a>@endif
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground">
                    <span class="calendar-count"><x-organigrama::icon name="cake" class="size-3.5" />{{ $datos['totales']['cumpleanos'] }} cumpleaños</span>
                    <span class="calendar-count is-anniversary"><x-organigrama::icon name="briefcase" class="size-3.5" />{{ $datos['totales']['aniversarios'] }} aniversarios laborales</span>
                </div>
            </div>
        @endif
        <p class="mb-4 text-sm text-green-ink empty:hidden" data-export-status role="status" aria-live="polite"></p>

        @if($datos['vista'] === 'anual')
            <div class="calendar-year-grid grid gap-5 md:grid-cols-2 2xl:grid-cols-3">
                @foreach($datos['meses'] as $mes)
                    <article class="calendar-card calendar-year-card" aria-label="{{ $mes['nombre'] }} {{ $datos['anio'] }}">
                        <div class="calendar-year-month-heading">
                            <h3><a class="inline-flex items-center gap-2 text-base font-bold text-foreground hover:text-green-ink" href="{{ route('organigrama.cumpleanos.index', ['anio' => $datos['anio'], 'mes' => $mes['numero'], 'departamento_id' => $datos['departamento']['id'] ?? null]) }}">{{ $mes['nombre'] }}<x-organigrama::icon name="arrow" class="size-3.5 text-green-dark" /></a></h3>
                            <span class="calendar-count"><x-organigrama::icon name="cake" class="size-3.5" />{{ count($mes['eventos']) }} <span class="sr-only">celebraciones</span></span>
                        </div>
                        <x-organigrama::calendar-month :mes="$mes" :anio="$datos['anio']" compact :departamento="$datos['departamento']['id'] ?? null" />
                        <div class="calendar-year-agenda">
                            <div class="calendar-section-heading">
                                <h4 class="flex items-center gap-2 text-xs font-semibold text-foreground"><x-organigrama::icon name="people" class="size-4 text-green-dark" />Celebraciones del mes</h4>
                                @if(count($mes['eventos']))<a class="calendar-text-button" href="{{ route('organigrama.cumpleanos.index', ['anio' => $datos['anio'], 'mes' => $mes['numero'], 'departamento_id' => $datos['departamento']['id'] ?? null]) }}">Ver mes<x-organigrama::icon name="arrow" class="size-3" /></a>@endif
                            </div>
                            <ul class="calendar-year-people max-h-32 overflow-y-auto" aria-label="Celebraciones de {{ mb_strtolower($mes['nombre']) }}">
                                @forelse($mes['eventos'] as $evento)
                                    <li>
                                        <a class="calendar-person-row is-compact" href="{{ $evento['url'] }}">
                                            <x-organigrama::calendar-avatar :evento="$evento" />
                                            <span class="calendar-person-copy"><span class="calendar-person-name">{{ $evento['nombre'] }}{{ $evento['ajustado'] ? ' *' : '' }}</span><x-organigrama::calendar-event-type :evento="$evento" /></span>
                                            <span class="calendar-row-date">{{ $evento['dia'] }} {{ mb_strtolower(mb_substr($mes['nombre'], 0, 3)) }}</span>
                                            <x-organigrama::icon name="arrow" class="size-3.5 text-muted-foreground" />
                                        </a>
                                    </li>
                                @empty
                                    <li class="calendar-year-empty"><span class="calendar-avatar"><x-organigrama::icon name="cake" class="size-4" /></span><span>Sin cumpleaños ni aniversarios este mes.</span></li>
                                @endforelse
                            </ul>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            @include('organigrama::cumpleanos.monthly')
        @endif
       <noscript><p class="mt-4 text-sm text-muted-foreground">Activa JavaScript para descargar los PDF. El calendario puede consultarse sin JavaScript.</p></noscript>
    </section>
</x-organigrama::layout>
