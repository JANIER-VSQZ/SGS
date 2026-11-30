@php
    $mesActual = $datos['meses'][0];
    $eventosMes = collect($mesActual['eventos']);
    $referencia = \Carbon\CarbonImmutable::parse($datos['referencia']);
    $primeraCelebracion = $eventosMes->first(fn ($evento) => $evento['fecha'] >= $datos['referencia']) ?? $eventosMes->first();
    $diaInicial = $primeraCelebracion['dia'] ?? ($referencia->year === $datos['anio'] && $referencia->month === $datos['mes'] ? $referencia->day : 1);
    $eventosIniciales = $eventosMes->where('dia', $diaInicial);
    $nombreMes = mb_strtolower($mesActual['nombre']);
@endphp

<div class="monthly-calendar-layout" data-monthly-calendar data-month-name="{{ $nombreMes }}" data-initial-day="{{ $diaInicial }}">
    <section class="calendar-card" aria-label="Calendario de {{ $nombreMes }}">
        <div class="calendar-month-bar">
            <div class="flex min-w-0 items-center gap-2">
                @if($anterior)<a class="calendar-nav-button" href="{{ $anterior }}" aria-label="Período anterior"><x-organigrama::icon name="arrow" class="size-4 rotate-180" /></a>@endif
                <form method="GET" action="{{ route('organigrama.cumpleanos.index') }}" class="calendar-month-picker" data-calendar-month-form>
                    <input type="hidden" name="anio" value="{{ $datos['anio'] }}">
                    <input type="hidden" name="vista" value="mensual">
                    @if($datos['departamento'])<input type="hidden" name="departamento_id" value="{{ $datos['departamento']['id'] }}">@endif
                    <label for="mes-calendario" class="sr-only">Cambiar mes</label>
                    <select id="mes-calendario" name="mes" data-calendar-month-select>
                        @foreach(\App\Services\Organigrama\CumpleanosService::MESES as $numero => $nombre)
                            <option value="{{ $numero }}" @selected($numero === $datos['mes'])>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <span class="text-xs text-muted-foreground">{{ $datos['anio'] }}</span>
                    <noscript><button type="submit" class="text-link text-xs">Ir</button></noscript>
                </form>
                @if($siguiente)<a class="calendar-nav-button" href="{{ $siguiente }}" aria-label="Período siguiente"><x-organigrama::icon name="arrow" class="size-4" /></a>@endif
            </div>
            <span class="calendar-count"><x-organigrama::icon name="cake" class="size-3.5" />{{ $eventosMes->count() }} <span class="hidden sm:inline">celebraciones</span><span class="sr-only sm:hidden">celebraciones</span></span>
        </div>

        <div class="calendar-month-grid" role="group" aria-label="Días de {{ $nombreMes }} de {{ $datos['anio'] }}">
            @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $nombre)
                <div class="calendar-weekday">{{ $nombre }}</div>
            @endforeach
            @foreach($mesActual['dias'] as $dia)
                @if($dia['del_mes'])
                    <button type="button" @class(['calendar-day', 'is-today' => $dia['hoy']]) data-calendar-day="{{ $dia['dia'] }}" data-birthdays="{{ collect($dia['eventos'])->where('tipo', 'cumpleanos')->count() }}" data-anniversaries="{{ collect($dia['eventos'])->where('tipo', 'aniversario')->count() }}" aria-label="{{ $dia['dia'] }} de {{ $nombreMes }}, {{ count($dia['eventos']) }} celebraciones" aria-pressed="{{ $dia['dia'] === $diaInicial ? 'true' : 'false' }}" aria-controls="celebraciones-del-dia" @if($dia['hoy']) aria-current="date" @endif>
                        <span class="calendar-day-number">{{ $dia['dia'] }}</span>
                        <span class="calendar-day-markers" aria-hidden="true">
                            @if(collect($dia['eventos'])->contains('tipo', 'cumpleanos'))<span class="bg-green-dark"></span>@endif
                            @if(collect($dia['eventos'])->contains('tipo', 'aniversario'))<span class="bg-primary"></span>@endif
                        </span>
                    </button>
                @else
                    <span class="calendar-day is-outside" aria-hidden="true"><span class="calendar-day-number">{{ $dia['dia'] }}</span></span>
                @endif
            @endforeach
        </div>
        <div class="calendar-legend">
            <span><i class="bg-green-dark" aria-hidden="true"></i>Cumpleaños</span>
            <span><i class="bg-primary" aria-hidden="true"></i>Aniversario laboral</span>
        </div>

        <div class="calendar-month-agenda">
            <div class="calendar-section-heading">
                <h3><x-organigrama::icon name="people" class="size-4 text-green-dark" /><span>Celebraciones en {{ $nombreMes }} <span class="text-muted-foreground">({{ $eventosMes->count() }})</span></span></h3>
                @if($eventosMes->count() > 4)<button type="button" class="calendar-text-button" data-calendar-toggle-list aria-expanded="false" aria-controls="celebraciones-del-mes"><span data-calendar-list-label>Ver todos</span><x-organigrama::icon name="arrow" class="size-3.5" /></button>@endif
            </div>
            <ul id="celebraciones-del-mes" class="calendar-agenda-list" data-calendar-month-list>
                @forelse($eventosMes as $evento)
                    <li>
                        <a class="calendar-person-row is-compact" href="#dia-{{ $evento['dia'] }}" data-calendar-pick-day="{{ $evento['dia'] }}">
                            <x-organigrama::calendar-avatar :evento="$evento" />
                            <span class="calendar-person-copy"><span class="calendar-person-name">{{ $evento['nombre'] }}{{ $evento['ajustado'] ? ' *' : '' }}</span><x-organigrama::calendar-event-type :evento="$evento" /></span>
                            <span class="calendar-row-date">{{ $evento['dia'] }} {{ mb_strtolower(mb_substr($mesActual['nombre'], 0, 3)) }}</span>
                            <x-organigrama::icon name="arrow" class="size-3.5 text-muted-foreground" />
                        </a>
                    </li>
                @empty
                    <li class="calendar-empty">No hay cumpleaños ni aniversarios este mes para los filtros seleccionados.</li>
                @endforelse
            </ul>
        </div>
    </section>

    <section class="calendar-card calendar-celebrations-card" aria-label="Celebraciones y próximas fechas">
        <div id="celebraciones-del-dia" data-day-detail>
            <div class="calendar-celebration-banner">
                <div class="relative z-10 min-w-0">
                    <p class="mb-1 text-sm font-semibold text-green-ink">Celebraciones del</p>
                    <h2 class="text-3xl font-bold tracking-tight text-foreground" data-calendar-day-title aria-live="polite" aria-atomic="true">{{ $diaInicial }} de {{ $nombreMes }}</h2>
                    <div class="mt-3 flex flex-wrap gap-2" aria-live="polite" aria-atomic="true">
                        <span class="calendar-count" data-day-birthdays @if(!$eventosIniciales->where('tipo', 'cumpleanos')->count()) hidden @endif>{{ $eventosIniciales->where('tipo', 'cumpleanos')->count() }} cumpleaños</span>
                        <span class="calendar-count is-anniversary" data-day-anniversaries @if(!$eventosIniciales->where('tipo', 'aniversario')->count()) hidden @endif>{{ $eventosIniciales->where('tipo', 'aniversario')->count() }} aniversarios laborales</span>
                        <span class="text-xs text-green-ink" data-day-no-events @if($eventosIniciales->isNotEmpty()) hidden @endif>Un día para seguir compartiendo</span>
                    </div>
                </div>
                <x-organigrama::celebration-art />
            </div>
            <div class="calendar-selected-agenda" aria-live="polite" aria-relevant="additions text">
                @foreach($eventosMes->groupBy('dia') as $dia => $eventos)
                    <section id="dia-{{ $dia }}" class="calendar-day-panel" data-celebration-day="{{ $dia }}">
                        <h3 class="calendar-day-panel-title">{{ $dia }} de {{ $nombreMes }}</h3>
                        <ul class="calendar-day-people">
                            @foreach($eventos as $evento)
                                <li>
                                    <a class="calendar-person-row" href="{{ $evento['url'] }}">
                                        <x-organigrama::calendar-avatar :evento="$evento" />
                                        <span class="calendar-person-copy">
                                            <span class="calendar-person-name">{{ $evento['nombre'] }}{{ $evento['ajustado'] ? ' *' : '' }}</span>
                                            <x-organigrama::calendar-event-type :evento="$evento" />
                                            <span class="calendar-person-department">{{ implode(' · ', $evento['departamentos']) ?: 'Sin departamento asignado hoy' }}</span>
                                            @if($evento['ajustado'])<span class="calendar-person-department">Fecha original: 29 de febrero; se muestra el 28 este año.</span>@endif
                                        </span>
                                        <span class="calendar-profile-link"><span class="hidden sm:inline">Ver ficha</span><x-organigrama::icon name="arrow" class="size-4" /></span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
                <div class="calendar-empty-day" data-day-empty @if($eventosIniciales->isNotEmpty()) hidden @endif>
                    <span class="calendar-empty-icon"><x-organigrama::icon name="calendar" class="size-6" /></span>
                    <p class="font-semibold text-foreground">No hay celebraciones este día</p>
                    <p class="mt-1 text-sm text-muted-foreground">Elige una fecha marcada para ver a quién celebramos.</p>
                </div>
            </div>
        </div>

        <div class="calendar-upcoming">
            <div class="calendar-section-heading">
                <h3><x-organigrama::icon name="calendar" class="size-4 text-green-dark" />Próximas celebraciones</h3>
                <label class="sr-only" for="proximas-celebraciones-rango">Período de próximas celebraciones</label>
                <select id="proximas-celebraciones-rango" class="calendar-range-select" data-upcoming-range><option value="30">30 días</option><option value="7">7 días</option></select>
            </div>
            <p class="mb-3 text-xs text-muted-foreground" data-upcoming-description>En los próximos 30 días, a partir de hoy.</p>
            <ul class="calendar-upcoming-list">
                @foreach($datos['proximos'] as $evento)
                    <li data-upcoming-event="{{ $evento['en_dias'] }}">
                        <a class="calendar-person-row" href="{{ $evento['url'] }}">
                            <span class="calendar-date-tile"><strong>{{ $evento['dia'] }}</strong><span>{{ mb_strtoupper(mb_substr(\App\Services\Organigrama\CumpleanosService::MESES[$evento['mes']], 0, 3)) }}</span></span>
                            <x-organigrama::calendar-avatar :evento="$evento" />
                            <span class="calendar-person-copy"><span class="calendar-person-name">{{ $evento['nombre'] }}</span><x-organigrama::calendar-event-type :evento="$evento" /><span class="calendar-person-department">{{ $evento['en_dias'] === 0 ? 'Hoy' : ($evento['en_dias'] === 1 ? 'Mañana' : 'En '.$evento['en_dias'].' días') }}</span></span>
                            <x-organigrama::icon name="arrow" class="size-4 text-muted-foreground" />
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="calendar-empty" data-upcoming-empty @if(count($datos['proximos'])) hidden @endif>No hay cumpleaños ni aniversarios en este período.</p>
        </div>
    </section>
</div>
