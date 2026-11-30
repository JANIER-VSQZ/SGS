@props(['eventos' => [], 'incluirAniversarios' => false])
<ul class="space-y-4">
    @forelse($eventos as $evento)
        <li class="flex items-start gap-3"><span class="rounded-lg bg-green-soft px-2.5 py-2 text-center text-xs font-semibold text-green-ink">{{ $evento['dia'] }}<br>{{ \Illuminate\Support\Str::limit(\App\Services\Organigrama\CumpleanosService::MESES[$evento['mes']], 3, '') }}</span><div class="min-w-0"><a class="text-link break-words" href="{{ $evento['url'] }}">{{ $evento['nombre'] }}</a>@if($incluirAniversarios)<div class="mt-1"><x-organigrama::calendar-event-type :evento="$evento" /></div>@endif<p class="mt-1 text-xs text-muted-foreground">{{ $evento['en_dias'] === 0 ? 'Hoy' : ($evento['en_dias'] === 1 ? 'Mañana' : 'En '.$evento['en_dias'].' días') }}{{ $evento['ajustado'] ? ' · Fecha original: 29 de febrero' : '' }}</p></div></li>
    @empty
        <li class="text-sm leading-relaxed text-muted-foreground">{{ $incluirAniversarios ? 'No hay cumpleaños ni aniversarios en los próximos 30 días.' : 'No hay cumpleaños en los próximos 30 días.' }}</li>
    @endforelse
</ul>
