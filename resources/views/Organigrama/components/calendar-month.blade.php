@props(['mes', 'anio', 'compact' => false, 'departamento' => null])
<div @class(['grid grid-cols-7', 'calendar-month-grid calendar-year-month' => $compact, 'min-w-[42rem]' => !$compact]) aria-label="{{ $mes['nombre'] }} {{ $anio }}">
    @foreach(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $nombre)
        <div @class(['calendar-weekday' => $compact, 'border-b border-border bg-background py-2 text-center text-xs font-semibold text-muted-foreground' => !$compact])>{{ $nombre }}</div>
    @endforeach
    @foreach($mes['dias'] as $dia)
        <div @class(['min-w-0', 'calendar-day' => $compact, 'is-outside' => $compact && !$dia['del_mes'], 'is-today' => $compact && $dia['hoy'], 'min-h-28 border-r border-b border-border/60 p-2' => !$compact, 'bg-background/60 text-muted-foreground' => !$compact && !$dia['del_mes'], 'bg-green-soft' => !$compact && count($dia['eventos']) > 0])>
            @if($compact && count($dia['eventos']))
                <a @class(['calendar-day-number font-bold', 'bg-green-soft text-green-ink' => collect($dia['eventos'])->contains('tipo', 'cumpleanos'), 'bg-yellow-soft text-foreground' => !collect($dia['eventos'])->contains('tipo', 'cumpleanos')]) href="{{ route('organigrama.cumpleanos.index', ['anio' => $anio, 'mes' => $mes['numero'], 'departamento_id' => $departamento]) }}#dia-{{ $dia['dia'] }}" aria-label="{{ $dia['dia'] }} de {{ $mes['nombre'] }}, {{ count($dia['eventos']) }} celebraciones" @if($dia['hoy']) aria-current="date" @endif>{{ $dia['dia'] }}</a>
            @else
                <span @class(['calendar-day-number' => $compact, 'inline-flex size-7 items-center justify-center rounded-full text-xs' => !$compact, 'bg-green-dark font-semibold text-green-dark-foreground' => !$compact && $dia['hoy'], 'font-semibold text-foreground' => !$compact && $dia['del_mes'] && !$dia['hoy']]) @if($dia['hoy']) aria-current="date" @endif>{{ $dia['dia'] }}</span>
            @endif
            @if($compact)
                <span class="calendar-day-markers" aria-hidden="true">
                    @if(collect($dia['eventos'])->contains('tipo', 'cumpleanos'))<span class="bg-green-dark"></span>@endif
                    @if(collect($dia['eventos'])->contains('tipo', 'aniversario'))<span class="bg-primary"></span>@endif
                </span>
            @endif
            @unless($compact)
                <ul class="mt-1 space-y-1">
                    @foreach(array_slice($dia['eventos'], 0, 3) as $evento)
                        <li><a class="block rounded bg-card px-1.5 py-1 text-xs leading-relaxed break-words text-green-ink hover:underline" href="#dia-{{ $dia['dia'] }}">{{ $evento['nombre'] }}@if($evento['ajustado']) <span title="Fecha original: 29 de febrero">*</span>@endif<br><x-organigrama::calendar-event-type :evento="$evento" /></a></li>
                    @endforeach
                    @if(count($dia['eventos']) > 3)<li><a class="block px-1.5 py-1 text-xs font-semibold text-green-ink underline" href="#dia-{{ $dia['dia'] }}">{{ count($dia['eventos']) - 3 }} más; ver el día</a></li>@endif
                </ul>
            @endunless
        </div>
    @endforeach
</div>
