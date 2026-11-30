<x-organigrama::layout title="Puestos">
    <x-organigrama::page-header title="Puestos" description="Posiciones concretas, ocupantes actuales e historial de cada equipo.">
        <a class="button-primary" href="{{ route('organigrama.puestos.create') }}">Registrar puesto <x-organigrama::icon name="arrow" class="size-4" /></a>
    </x-organigrama::page-header>
    <form method="GET" action="{{ route('organigrama.puestos.index') }}" class="panel mb-6 p-5" aria-label="Filtros de puestos">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <x-organigrama::input name="q" label="Buscar por nombre del cargo" :value="$filtros['q'] ?? ''" maxlength="120" />
            <x-organigrama::select name="departamento_id" label="Departamento" :options="$departamentos" :value="$filtros['departamento_id'] ?? ''" />
            <x-organigrama::select name="cargo_id" label="Cargo" :options="$cargos" :value="$filtros['cargo_id'] ?? ''" />
            <x-organigrama::select name="estado" label="Estado" :options="['activo' => 'Activo', 'inactivo' => 'Inactivo']" :value="$filtros['estado'] ?? ''" />
            <x-organigrama::select name="ocupacion" label="Ocupación actual" :options="['ocupado' => 'Con ocupante', 'vacante' => 'Sin ocupante']" :value="$filtros['ocupacion'] ?? ''" />
        </div>
        <div class="mt-4 flex gap-2"><button type="submit" class="button-primary">Buscar</button><a class="button-secondary" href="{{ route('organigrama.puestos.index') }}">Limpiar filtros</a></div>
    </form>
    <section class="panel overflow-hidden" aria-label="Puestos registrados">
        <div class="border-b border-border px-5 py-4 text-sm text-muted-foreground">{{ $puestos->total() }} puestos encontrados</div>
        @include('organigrama::partials.puestos-table', ['puestos' => $puestos])
    </section>
</x-organigrama::layout>
