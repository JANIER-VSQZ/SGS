@php($editando = $asignacion->exists)
@php($urlVolver = $puestoOrigenId !== null ? route('organigrama.puestos.show', $puestoOrigenId) : ($editando ? route('organigrama.asignaciones.show', $asignacion) : route('organigrama.asignaciones.index')))
<x-organigrama::layout :title="$editando ? 'Editar asignación' : 'Nueva asignación'">
    <x-organigrama::page-header :title="$editando ? 'Editar asignación' : 'Nueva asignación'" description="Los períodos programados incluyen el día de inicio y el de finalización.">
        <a class="button-secondary" href="{{ $urlVolver }}">Volver</a>
    </x-organigrama::page-header>
    @if ($soloVacantes && $puestos->isEmpty())
        <div class="panel mb-5 p-5 text-sm text-muted-foreground">No hay puestos vacantes disponibles hoy.</div>
    @elseif ($empleados->isEmpty() || $puestos->isEmpty())
        <div class="panel mb-5 p-5 text-sm text-muted-foreground">Primero registra <a class="text-link"
                href="{{ route('organigrama.empleados.create') }}">empleados</a> y <a class="text-link"
                href="{{ route('organigrama.puestos.create') }}">puestos</a>.</div>
    @endif
    <form method="POST"
        action="{{ $editando ? route('organigrama.asignaciones.update', $asignacion) : route('organigrama.asignaciones.store') }}"
        class="panel max-w-4xl p-5 sm:p-8"
        @if ($editando) data-confirm="¿Guardar la corrección de fechas o designación? Se actualizará este período del historial." @endif>
        @csrf @if ($editando)
            @method('PUT')
        @endif
        @if ($puestoOrigenId !== null)
            <input type="hidden" name="puesto_origen_id" value="{{ $puestoOrigenId }}">
        @endif
        @if ($editando)
            <dl class="mb-6 grid gap-4 border-b border-border pb-6 sm:grid-cols-2">
                <div>
                    <dt class="detail-label">Empleado</dt>
                    <dd class="detail-value">{{ $asignacion->empleado->nombre_completo }}</dd>
                </div>
                <div>
                    <dt class="detail-label">Puesto</dt>
                    <dd class="detail-value">{{ $asignacion->puesto->cargo->nombre }} ·
                        {{ $asignacion->puesto->departamento->nombre }}</dd>
                </div>
            </dl>
        @endif
        <div class="grid gap-5 sm:grid-cols-2">
            @if (!$editando)
                <x-organigrama::select name="empleado_id" label="Empleado" :options="$empleados" :value="$asignacion->empleado_id" required
                    placeholder="Seleccione un empleado" searchable />
                <x-organigrama::select name="puesto_id" label="Puesto" :options="$puestos" :value="$asignacion->puesto_id" required
                    :placeholder="$soloVacantes ? 'Seleccione un puesto vacante' : 'Seleccione un puesto'"
                    :hint="$soloVacantes ? 'Se muestran los puestos activos sin ocupante hoy.' : ''" searchable />
            @endif
            <x-organigrama::input type="date" name="fecha_inicio" label="Fecha de inicio" :value="$asignacion->fecha_inicio?->toDateString()" required
                min="0001-01-01" />
            <x-organigrama::input type="date" name="fecha_fin" label="Fecha de finalización (opcional)" :value="$asignacion->fecha_fin?->toDateString()"
                min="0001-01-01" hint="Deja el campo vacío para un período sin finalización." />
        </div>
        <div class="mt-6"><input type="hidden" name="es_principal" value="0"><label
                class="flex items-center gap-3 text-sm font-medium text-foreground"><input class="size-4 accent-green-dark"
                    type="checkbox" name="es_principal" value="1" @checked((bool) old('es_principal', $asignacion->es_principal))
                    aria-describedby="principal-help"> Designar como puesto principal</label>
            <p id="principal-help" class="mt-2 text-xs leading-relaxed text-muted-foreground">La designación corresponde a todo
                este período. El empleado puede ocupar varios puestos, con un solo principal en fechas coincidentes.</p>
            @error('es_principal')
                <p class="mt-1 text-xs text-destructive">{{ $message }}</p>
            @enderror
        </div>
        <p class="mt-6 text-xs leading-relaxed text-muted-foreground">Las asignaciones vigentes o futuras requieren empleados y
            puestos activos. Para sustituir a un ocupante hoy, finaliza su asignación con la fecha de hoy desde su ficha.</p>
        <div class="mt-7 flex gap-3 border-t border-border pt-6"><button type="submit" class="button-primary"
                @disabled($empleados->isEmpty() || $puestos->isEmpty())>{{ $editando ? 'Guardar cambios' : 'Registrar asignación' }}</button><a
                class="button-secondary"
                href="{{ $urlVolver }}">Cancelar</a>
        </div>
    </form>
</x-organigrama::layout>
