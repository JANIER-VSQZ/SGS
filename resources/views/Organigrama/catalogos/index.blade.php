@php($titulo = ucfirst($recurso))
<x-organigrama::layout :title="$titulo">
    <x-organigrama::page-header :title="$titulo" :description="$recurso === 'departamentos' ? 'Organiza las áreas que forman tu institución.' : 'Administra las funciones del catálogo institucional.'">
        <a class="button-primary" href="{{ route('organigrama.'. $recurso.'.create') }}">Nuevo {{ $singular }} <x-organigrama::icon name="arrow" class="size-4" /></a>
    </x-organigrama::page-header>

    <form method="GET" action="{{ route('organigrama.'. $recurso.'.index') }}" class="panel mb-6 p-5" aria-label="Filtros de {{ $recurso }}">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-organigrama::input name="q" label="Buscar por nombre" :value="$filtros['q'] ?? ''" maxlength="120" />
            <x-organigrama::select name="estado" label="Estado" :options="['activo' => 'Activo', 'inactivo' => 'Inactivo']" :value="$filtros['estado'] ?? ''" />
        </div>
        <div class="mt-4 flex gap-2"><button type="submit" class="button-primary">Buscar</button><a class="button-secondary" href="{{ route('organigrama.'. $recurso.'.index') }}">Limpiar filtros</a></div>
    </form>

    <section class="panel overflow-hidden" aria-label="{{ $titulo }} registrados">
        <div class="border-b border-border px-5 py-4 text-sm text-muted-foreground">{{ $registros->total() }} registros encontrados</div>
        <div class="table-scroll" tabindex="0" aria-label="Listado de {{ $recurso }}">
            <table class="data-table">
                <thead><tr><th scope="col">Nombre</th><th scope="col">Puestos asociados</th><th scope="col">Estado</th><th scope="col">Acciones</th></tr></thead>
                <tbody>
                    @forelse($registros as $registro)
                        <tr>
                            <td><a class="text-link" href="{{ route('organigrama.'. $recurso.'.show', $registro) }}">{{ $registro->nombre }}</a></td>
                            <td>{{ $registro->puestos_count }}</td>
                            <td><x-organigrama::state-badge :state="$registro->estado" /></td>
                            <td><div class="flex gap-3"><a class="text-link" href="{{ route('organigrama.'. $recurso.'.show', $registro) }}">Ver</a><a class="text-link" href="{{ route('organigrama.'. $recurso.'.edit', $registro) }}">Editar</a></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><x-organigrama::empty-state :icon="$recurso === 'departamentos' ? 'building' : 'briefcase'" title="No hay registros para mostrar">Crea un {{ $singular }} o ajusta los filtros de búsqueda.</x-organigrama::empty-state></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $registros->links() }}
    </section>
</x-organigrama::layout>
