@php($editando = $registro->exists)
@php($titulo = ($editando ? 'Editar ' : 'Nuevo ').$singular)
<x-organigrama::layout :title="$titulo">
    <x-organigrama::page-header :title="$titulo" description="Los campos con asterisco son obligatorios.">
        <a class="button-secondary" href="{{ $editando ? route('organigrama.'. $recurso.'.show', $registro) : route('organigrama.'. $recurso.'.index') }}">Volver</a>
    </x-organigrama::page-header>

    <form method="POST" action="{{ $editando ? route('organigrama.'. $recurso.'.update', $registro) : route('organigrama.'. $recurso.'.store') }}" class="panel max-w-3xl p-5 sm:p-8">
        @csrf
        @if($editando) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <x-organigrama::input name="nombre" label="Nombre" :value="$registro->nombre" required maxlength="150" />
            @if(!$editando)
                <x-organigrama::select name="estado" label="Estado inicial" :options="['activo' => 'Activo', 'inactivo' => 'Inactivo']" value="activo" required placeholder="Seleccione un estado" />
            @else
                <div><p class="form-label">Estado actual</p><x-organigrama::state-badge :state="$registro->estado" /><p class="mt-2 text-xs text-muted-foreground">Puedes cambiarlo desde la ficha del {{ $singular }}.</p></div>
            @endif
        </div>
        <x-organigrama::textarea name="descripcion" label="Descripción (opcional)" :value="$registro->descripcion" maxlength="10000" class="mt-5" />
        <div class="mt-8 flex flex-wrap gap-3 border-t border-border pt-6">
            <button type="submit" class="button-primary">{{ $editando ? 'Guardar cambios' : 'Registrar '.$singular }}</button>
            <a class="button-secondary" href="{{ $editando ? route('organigrama.'. $recurso.'.show', $registro) : route('organigrama.'. $recurso.'.index') }}">Cancelar</a>
        </div>
    </form>
</x-organigrama::layout>
