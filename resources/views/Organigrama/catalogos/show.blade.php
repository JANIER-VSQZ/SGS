<x-organigrama::layout :title="$registro->nombre">
    <x-organigrama::page-header :title="$registro->nombre" :description="ucfirst($singular)">
        <a class="button-secondary" href="{{ route('organigrama.'. $recurso.'.index') }}">Ver {{ $recurso }}</a>
        <a class="button-primary" href="{{ route('organigrama.'. $recurso.'.edit', $registro) }}">Editar información</a>
        <x-organigrama::state-action :route="route('organigrama.'. $recurso.'.estado', $registro)" :state="$registro->estado" :name="$registro->nombre" />
    </x-organigrama::page-header>
    <section class="panel p-5 sm:p-7" aria-label="Información del {{ $singular }}">
        <dl class="grid gap-6 sm:grid-cols-3">
            <div><dt class="detail-label">Estado</dt><dd class="mt-2"><x-organigrama::state-badge :state="$registro->estado" /></dd></div>
            <div><dt class="detail-label">Puestos asociados</dt><dd class="detail-value">{{ $puestos->total() }}</dd></div>
            <div class="sm:col-span-3"><dt class="detail-label">Descripción</dt><dd class="detail-value whitespace-pre-wrap">{{ $registro->descripcion ?? 'Sin descripción' }}</dd></div>
        </dl>
    </section>

    <section class="mt-7" aria-labelledby="puestos-titulo">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h2 id="puestos-titulo" class="text-lg font-semibold text-foreground">Puestos asociados</h2><a class="button-secondary" href="{{ route('organigrama.puestos.create') }}">Registrar puesto</a></div>
        <div class="panel overflow-hidden">@include('organigrama::partials.puestos-table', ['puestos' => $puestos])</div>
    </section>
    <p class="mt-4 text-xs text-muted-foreground">Para desactivar este {{ $singular }}, primero deben desactivarse sus puestos activos.</p>
</x-organigrama::layout>
