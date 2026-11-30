@props(['route', 'inicio', 'fin', 'nombre', 'cerradaEn' => null])
@php($hoy = today()->toDateString())
@if(!$cerradaEn && (!$fin || $fin->toDateString() >= $hoy))
    <section class="panel mt-7 max-w-3xl p-5 sm:p-7" aria-labelledby="finalizar-titulo">
        <h2 id="finalizar-titulo" class="text-lg font-semibold text-foreground">Finalizar {{ $nombre }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-muted-foreground">Si eliges la fecha de hoy, el cierre se aplica al guardar. Las fechas programadas incluyen el último día. Se conserva el historial.</p>
        <form method="POST" action="{{ $route }}" class="mt-5" data-confirm="¿Registrar la finalización de esta {{ $nombre }} en la fecha indicada? Se conservará el historial.">
            @csrf @method('PATCH')
            <x-organigrama::input type="date" name="fecha_fin" label="Fecha de finalización" required :min="$inicio->toDateString()" :max="$fin?->toDateString()" :value="max($hoy, $inicio->toDateString())" class="max-w-sm" />
            <button type="submit" class="button-secondary mt-4 text-destructive">Registrar finalización</button>
        </form>
    </section>
@endif
