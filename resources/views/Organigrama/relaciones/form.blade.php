@php($editando = $relacion->exists)
@php($urlVolver = $puestoOrigenId !== null ? route('organigrama.puestos.show', $puestoOrigenId) : ($editando ? route('organigrama.jerarquias.show', $relacion) : route('organigrama.jerarquias.index')))
<x-organigrama::layout :title="$editando ? 'Editar relación' : 'Nueva relación'">
    <x-organigrama::page-header :title="$editando ? 'Editar relación' : 'Nueva relación'" description="Un puesto puede tener varios superiores. No se permiten jerarquías circulares."><a class="button-secondary" href="{{ $urlVolver }}">Volver</a></x-organigrama::page-header>
    @if($puestos->count() < 2)<div class="panel mb-5 p-5 text-sm text-muted-foreground">Registra al menos dos <a class="text-link" href="{{ route('organigrama.puestos.create') }}">puestos</a> para establecer una relación.</div>@endif
    <form method="POST" action="{{ $editando ? route('organigrama.jerarquias.update', $relacion) : route('organigrama.jerarquias.store') }}" class="panel max-w-4xl p-5 sm:p-8" @if($editando) data-confirm="¿Guardar los cambios de esta relación? Si cambian los puestos o el tipo, se conservará el tramo previo." @endif>
        @csrf @if($editando) @method('PUT') @endif
        @if($puestoOrigenId !== null)
            <input type="hidden" name="puesto_origen_id" value="{{ $puestoOrigenId }}">
        @endif
        @if($editando)<div class="mb-6 rounded-xl bg-background p-4 text-sm leading-relaxed text-muted-foreground">Inicio original: <strong>{{ $relacion->fecha_inicio->format('d/m/Y') }}</strong>. Si cambias los puestos o el tipo, indica un nuevo inicio posterior a esa fecha y dentro del período anterior. El sistema cerrará el tramo previo el día anterior y conservará ambos registros.</div>@endif
        <div class="grid gap-5 sm:grid-cols-2">
            <x-organigrama::select name="puesto_superior_id" label="Puesto superior" :options="$puestos" :value="$relacion->puesto_superior_id" required placeholder="Seleccione un superior" searchable />
            <x-organigrama::select name="puesto_subordinado_id" label="Puesto subordinado" :options="$puestos" :value="$relacion->puesto_subordinado_id" required placeholder="Seleccione un subordinado" searchable />
            <x-organigrama::select name="tipo" label="Tipo de supervisión" :options="$tipos" :value="$relacion->tipo" required placeholder="Seleccione un tipo" />
            <x-organigrama::input type="date" name="fecha_inicio" label="Fecha de inicio" :value="$relacion->fecha_inicio?->toDateString()" required min="0001-01-01" />
            <x-organigrama::input type="date" name="fecha_fin" label="Fecha de finalización (opcional)" :value="$relacion->fecha_fin?->toDateString()" min="0001-01-01" hint="Vacío significa sin finalización prevista." />
        </div>
        <p class="mt-6 text-xs leading-relaxed text-muted-foreground">Se revisan todas las fechas del período, incluso las futuras. Los puestos vacantes también pueden tener superiores y subordinados.</p>
        <div class="mt-7 flex gap-3 border-t border-border pt-6"><button class="button-primary" type="submit" @disabled($puestos->count() < 2)>{{ $editando ? 'Guardar cambios' : 'Registrar relación' }}</button><a class="button-secondary" href="{{ $urlVolver }}">Cancelar</a></div>
    </form>
</x-organigrama::layout>
