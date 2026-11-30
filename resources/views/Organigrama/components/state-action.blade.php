@props(['route', 'state', 'name'])
@php($activo = $state->value === 'activo')
<form action="{{ $route }}" method="POST" data-confirm="¿{{ $activo ? 'Desactivar' : 'Reactivar' }} {{ $name }}? Se conservará su historial.">
    @csrf @method('PATCH')
    <input type="hidden" name="estado" value="{{ $activo ? 'inactivo' : 'activo' }}">
    <button type="submit" class="button-secondary {{ $activo ? 'text-destructive' : 'text-green-ink' }}">{{ $activo ? 'Desactivar' : 'Reactivar' }}</button>
</form>
