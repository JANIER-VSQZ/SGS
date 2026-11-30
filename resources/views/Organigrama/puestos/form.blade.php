@php($editando = $puesto->exists)
<x-organigrama::layout :title="$editando ? 'Editar puesto' : 'Registrar puesto'">
    <x-organigrama::page-header :title="$editando ? 'Editar puesto' : 'Registrar puesto'" description="Los campos con asterisco son obligatorios.">
        <a class="button-secondary" href="{{ $editando ? route('organigrama.puestos.show', $puesto) : route('organigrama.puestos.index') }}">Volver</a>
    </x-organigrama::page-header>
    @if($cargos->isEmpty() || $departamentos->isEmpty())
        <div class="panel mb-5 p-5 text-sm leading-relaxed text-muted-foreground">Antes de registrar un puesto, crea al menos un <a class="text-link" href="{{ route('organigrama.cargos.create') }}">cargo activo</a> y un <a class="text-link" href="{{ route('organigrama.departamentos.create') }}">departamento activo</a>.</div>
    @endif
    <form method="POST" action="{{ $editando ? route('organigrama.puestos.update', $puesto) : route('organigrama.puestos.store') }}" class="panel max-w-4xl p-5 sm:p-8">
        @csrf
        @if($editando) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <x-organigrama::select name="cargo_id" label="Cargo" :options="$cargos" :value="$puesto->cargo_id" required placeholder="Seleccione un cargo" />
            <x-organigrama::select name="departamento_id" label="Departamento" :options="$departamentos" :value="$puesto->departamento_id" required placeholder="Seleccione un departamento" />
            @if(!$editando)
                <x-organigrama::select name="estado" label="Estado inicial" :options="['activo' => 'Activo', 'inactivo' => 'Inactivo']" value="activo" required placeholder="Seleccione un estado" />
            @else
                <div><p class="form-label">Estado actual</p><x-organigrama::state-badge :state="$puesto->estado" /><p class="mt-2 text-xs text-muted-foreground">Puedes cambiarlo desde la ficha del puesto.</p></div>
            @endif
        </div>
        <x-organigrama::textarea name="descripcion" label="Descripción (opcional)" :value="$puesto->descripcion" maxlength="10000" class="mt-5" />
        <p class="mt-5 text-xs leading-relaxed text-muted-foreground">Desde la ficha del puesto puedes asignar empleados y superiores. El historial existente se conserva al editar el puesto.</p>
        <div class="mt-8 flex flex-wrap gap-3 border-t border-border pt-6">
            <button type="submit" class="button-primary" @disabled($cargos->isEmpty() || $departamentos->isEmpty())>{{ $editando ? 'Guardar cambios' : 'Registrar puesto' }}</button>
            <a class="button-secondary" href="{{ $editando ? route('organigrama.puestos.show', $puesto) : route('organigrama.puestos.index') }}">Cancelar</a>
        </div>
    </form>
</x-organigrama::layout>
