@use('App\Models\Organigrama\Empleado')

@php
    $editando = $empleado->exists;
    $correosFormulario = old('correos', $editando ? $empleado->correos->map(fn ($dato) => $dato->only('correo', 'tipo', 'es_principal'))->all() : []);
    $telefonosFormulario = old('telefonos', $editando ? $empleado->telefonos->map(fn ($dato) => $dato->only('numero', 'es_principal'))->all() : []);
    $contactosFormulario = $editando ? $empleado->contactosEmergencia->map(fn ($contacto) => [
        ...$contacto->only('id', 'parentesco_id', 'nombres', 'apellidos', 'municipio_residencia_id', 'observaciones'),
        'telefonos' => $contacto->telefonos->map(fn ($telefono) => $telefono->only('numero', 'es_principal'))->all(),
    ])->all() : [];
    if (old('contactos_presentes')) {
        $contactosFormulario = array_filter((array) old('contactos_emergencia', []), 'is_array');
    }
    $correosFormulario = $correosFormulario ?: [['correo' => '', 'tipo' => 'personal', 'es_principal' => false]];
    $telefonosFormulario = $telefonosFormulario ?: [['numero' => '', 'es_principal' => false]];
    $contactosFormulario = $contactosFormulario ?: [[]];
    $opcionesParentesco = $parentescos->mapWithKeys(fn ($parentesco) => [$parentesco->id => $parentesco->nombre.($parentesco->estado->value === 'inactivo' ? ' (inactivo)' : '')]);
    $proyectosSeleccionados = $editando && ! old('proyectos_presentes') ? $empleado->proyectos->modelKeys() : [];
@endphp

<x-organigrama::layout :title="$editando ? 'Editar empleado' : 'Registrar empleado'">
    <x-organigrama::page-header :title="$editando ? 'Editar empleado' : 'Registrar empleado'" description="Completa la información personal y de contacto del empleado.">
        <a class="button-secondary" href="{{ $editando ? route('organigrama.empleados.show', $empleado) : route('organigrama.empleados.index') }}">Volver</a>
    </x-organigrama::page-header>

    <form method="POST" action="{{ $editando ? route('organigrama.empleados.update', $empleado) : route('organigrama.empleados.store') }}" enctype="multipart/form-data" class="panel max-w-5xl space-y-8 p-5 sm:p-8" @if(!$editando) novalidate @endif>
        @csrf
        @if($editando) @method('PUT') @endif

        <section aria-labelledby="datos-personales">
            <h2 id="datos-personales" class="mb-5 text-lg font-semibold text-foreground">Información personal</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-organigrama::input name="nombres" label="Nombres" :value="$empleado->nombres" required maxlength="100" autocomplete="given-name" />
                <x-organigrama::input name="apellidos" label="Apellidos" :value="$empleado->apellidos" required maxlength="100" autocomplete="family-name" />
                <x-organigrama::input type="date" name="fecha_nacimiento" label="Fecha de nacimiento" :value="$empleado->fecha_nacimiento?->toDateString()" required min="0001-01-01"
                    :max="Empleado::fechaNacimientoMaxima()" :hint="'El empleado debe tener al menos '.Empleado::EDAD_MINIMA.' años cumplidos.'" />
                <x-organigrama::input type="date" name="fecha_ingreso" label="Fecha de ingreso (opcional)" :value="$empleado->fecha_ingreso?->toDateString()" min="0001-01-01" :max="today()->toDateString()" />
                <x-organigrama::select name="tipo_vinculacion_id" label="Tipo de vinculación" :options="$tiposVinculacion->mapWithKeys(fn ($tipo) => [$tipo->id => $tipo->nombre.($tipo->estado->value === 'inactivo' ? ' (inactivo)' : '')])" :value="$empleado->tipo_vinculacion_id" :required="! $editando" :placeholder="$editando ? 'Sin especificar' : 'Seleccione un tipo de vinculación'" />
                @if(!$editando)
                    <x-organigrama::select name="estado" label="Estado inicial" :options="['activo' => 'Activo', 'inactivo' => 'Inactivo']" value="activo" required placeholder="Seleccione un estado" />
                @else
                    <div><p class="form-label">Estado actual</p><x-organigrama::state-badge :state="$empleado->estado" /><p class="mt-2 text-xs text-muted-foreground">Puedes cambiarlo desde el perfil del empleado.</p></div>
                @endif
                @include('organigrama::empleados.partials.residencia', ['prefijoClave' => '', 'prefijoNombre' => '', 'municipioId' => $empleado->municipio_residencia_id, 'residenciaObligatoria' => ! $editando])
                @if($departamentosGeograficos->isEmpty() || $municipios->isEmpty())
                    <p class="text-xs text-muted-foreground sm:col-span-2">Carga departamentos y municipios en sus catálogos para poder seleccionarlos.</p>
                @endif
                <x-organigrama::select name="sede_id" label="Sede" :options="$sedes->mapWithKeys(fn ($sede) => [$sede->id => $sede->nombre.($sede->estado->value === 'inactivo' ? ' (inactiva)' : '')])" :value="$empleado->sede_id" :required="! $editando" :placeholder="$editando ? 'Sin especificar' : 'Seleccione una sede'" />
            </div>
        </section>

        <fieldset class="border-t border-border pt-7" aria-labelledby="proyectos-titulo">
            <legend id="proyectos-titulo" class="pr-3 text-lg font-semibold text-foreground">Proyectos</legend>
            <input type="hidden" name="proyectos_presentes" value="1">
            @if($proyectos->isNotEmpty())
                <x-organigrama::select name="proyecto_ids" label="Seleccionar proyectos (opcional)"
                    :options="$proyectos->mapWithKeys(fn ($proyecto) => [$proyecto->id => $proyecto->nombre.($proyecto->activo ? '' : ' (inactivo)')])"
                    :value="$proyectosSeleccionados" placeholder="Busca por nombre" searchable multiple />
            @else
                <p class="text-sm text-muted-foreground">No hay proyectos disponibles para asignar.</p>
                @error('proyecto_ids')<p class="mt-2 text-xs text-destructive">{{ $message }}</p>@enderror
                @error('proyecto_ids.*')<p class="mt-2 text-xs text-destructive">{{ $message }}</p>@enderror
            @endif
        </fieldset>

        <section class="border-t border-border pt-7" aria-labelledby="correos-titulo">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h2 id="correos-titulo" class="text-lg font-semibold text-foreground">Correos electrónicos</h2><p class="mt-1 text-sm text-muted-foreground">{{ $editando ? 'Puedes registrar hasta diez y marcar uno como principal.' : 'Registra entre uno y diez correos electrónicos. Puedes marcar uno como principal.' }}</p></div><button type="button" class="button-secondary" data-repeater-add="correos">Agregar correo</button></div>
            <input type="hidden" name="correos_presentes" value="1">
            <div class="space-y-4" data-repeater-list="correos">
                @foreach($correosFormulario as $indice => $correo)
                    <fieldset class="grid gap-4 rounded-lg border border-border p-4 sm:grid-cols-[1fr_12rem_auto_auto] sm:items-end" data-repeater-item data-repeater-index="{{ $indice }}">
                        <legend class="sr-only">Correo {{ $loop->iteration }}</legend>
                        <x-organigrama::input type="email" name="correos[{{ $indice }}][correo]" label="Correo" :value="$correo['correo'] ?? ''" maxlength="254" autocomplete="email" />
                        <x-organigrama::select name="correos[{{ $indice }}][tipo]" label="Tipo" :options="['personal' => 'Personal', 'institucional' => 'Institucional']" :value="$correo['tipo'] ?? 'personal'" placeholder="Seleccione" />
                        <label class="flex items-center gap-2 pb-2 text-sm text-foreground"><input type="checkbox" name="correos[{{ $indice }}][es_principal]" value="1" @checked(filter_var($correo['es_principal'] ?? false, FILTER_VALIDATE_BOOLEAN)) class="size-4 accent-green-dark"> Principal</label>
                        <button type="button" class="button-secondary" data-repeater-remove>Quitar</button>
                    </fieldset>
                @endforeach
            </div>
            <template data-repeater-template="correos"><fieldset class="grid gap-4 rounded-lg border border-border p-4 sm:grid-cols-[1fr_12rem_auto_auto] sm:items-end" data-repeater-item data-repeater-index="__INDEX__">
                <x-organigrama::input type="email" name="correos[__INDEX__][correo]" label="Correo" maxlength="254" autocomplete="email" />
                <x-organigrama::select name="correos[__INDEX__][tipo]" label="Tipo" :options="['personal' => 'Personal', 'institucional' => 'Institucional']" value="personal" placeholder="Seleccione" />
                <label class="flex items-center gap-2 pb-2 text-sm text-foreground"><input type="checkbox" name="correos[__INDEX__][es_principal]" value="1" class="size-4 accent-green-dark"> Principal</label>
                <button type="button" class="button-secondary" data-repeater-remove>Quitar</button>
            </fieldset></template>
            @error('correos')<p class="mt-2 text-xs text-destructive">{{ $message }}</p>@enderror
        </section>

        <section class="border-t border-border pt-7" aria-labelledby="telefonos-titulo">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h2 id="telefonos-titulo" class="text-lg font-semibold text-foreground">Teléfonos del empleado</h2><p class="mt-1 text-sm text-muted-foreground">{{ $editando ? 'Puedes registrar hasta diez y marcar uno como principal.' : 'Registra entre uno y diez teléfonos. Puedes marcar uno como principal.' }}</p></div><button type="button" class="button-secondary" data-repeater-add="telefonos">Agregar teléfono</button></div>
            <input type="hidden" name="telefonos_presentes" value="1">
            <div class="space-y-4" data-repeater-list="telefonos">
                @foreach($telefonosFormulario as $indice => $telefono)
                    <fieldset class="grid gap-4 rounded-lg border border-border p-4 sm:grid-cols-[1fr_auto_auto] sm:items-end" data-repeater-item data-repeater-index="{{ $indice }}">
                        <x-organigrama::input type="tel" name="telefonos[{{ $indice }}][numero]" label="Número" :value="$telefono['numero'] ?? ''" maxlength="25" autocomplete="tel" />
                        <label class="flex items-center gap-2 pb-2 text-sm text-foreground"><input type="checkbox" name="telefonos[{{ $indice }}][es_principal]" value="1" @checked(filter_var($telefono['es_principal'] ?? false, FILTER_VALIDATE_BOOLEAN)) class="size-4 accent-green-dark"> Principal</label>
                        <button type="button" class="button-secondary" data-repeater-remove>Quitar</button>
                    </fieldset>
                @endforeach
            </div>
            <template data-repeater-template="telefonos"><fieldset class="grid gap-4 rounded-lg border border-border p-4 sm:grid-cols-[1fr_auto_auto] sm:items-end" data-repeater-item data-repeater-index="__INDEX__">
                <x-organigrama::input type="tel" name="telefonos[__INDEX__][numero]" label="Número" maxlength="25" autocomplete="tel" />
                <label class="flex items-center gap-2 pb-2 text-sm text-foreground"><input type="checkbox" name="telefonos[__INDEX__][es_principal]" value="1" class="size-4 accent-green-dark"> Principal</label>
                <button type="button" class="button-secondary" data-repeater-remove>Quitar</button>
            </fieldset></template>
            @error('telefonos')<p class="mt-2 text-xs text-destructive">{{ $message }}</p>@enderror
        </section>

        <section class="border-t border-border pt-7" aria-labelledby="contactos-titulo">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h2 id="contactos-titulo" class="text-lg font-semibold text-foreground">Contactos de emergencia</h2><p class="mt-1 text-sm text-muted-foreground">{{ $editando ? 'Hasta dos contactos, ordenados por prioridad.' : 'Registra al menos un contacto. Puedes agregar hasta dos por orden de prioridad.' }}</p></div><button type="button" class="button-secondary" data-repeater-add="contactos_emergencia">Agregar contacto</button></div>
            <input type="hidden" name="contactos_presentes" value="1">
            <div class="space-y-5" data-repeater-list="contactos_emergencia">
                @foreach($contactosFormulario as $indice => $contacto)
                    @include('organigrama::empleados.partials.contacto-emergencia', ['indice' => $indice, 'contacto' => $contacto, 'titulo' => 'Contacto '.$loop->iteration])
                @endforeach
            </div>
            <template data-repeater-template="contactos_emergencia">
                @include('organigrama::empleados.partials.contacto-emergencia', ['indice' => '__INDEX__', 'contacto' => [], 'titulo' => 'Contacto nuevo'])
            </template>
            @error('contactos_emergencia')<p class="mt-2 text-xs text-destructive">{{ $message }}</p>@enderror
            @if($parentescos->isEmpty() || $municipios->isEmpty())<p class="mt-3 text-xs text-muted-foreground">Para guardar contactos de emergencia, primero carga municipios y parentescos en sus catálogos.</p>@endif
        </section>

        <section class="border-t border-border pt-7" aria-labelledby="fotografia-titulo">
            <h2 id="fotografia-titulo" class="mb-4 text-lg font-semibold text-foreground">Fotografía y observaciones</h2>
            <label for="fotografia" class="form-label">Fotografía (opcional)</label>
            @if($empleado->fotografia)
                <div class="mb-4 flex items-center gap-4"><x-organigrama::avatar :empleado="$empleado" class="size-20" /><label class="flex items-center gap-2 text-sm text-muted-foreground"><input type="checkbox" name="eliminar_fotografia" value="1" @checked(old('eliminar_fotografia') === '1') class="size-4 accent-green-dark"> Retirar fotografía actual</label></div>
            @endif
            <input type="file" id="fotografia" name="fotografia" accept="image/jpeg,image/png,image/webp" class="form-input" aria-describedby="fotografia-help" aria-invalid="{{ $errors->has('fotografia') ? 'true' : 'false' }}">
            <div id="fotografia-help" class="mt-2 text-xs text-muted-foreground">JPEG, PNG o WebP. Máximo 2 MB. Una nueva fotografía reemplaza a la anterior.</div>
            @error('fotografia')<p class="mt-1 text-xs text-destructive">{{ $message }}</p>@enderror
            <x-organigrama::textarea name="observaciones" label="Observaciones generales" :value="$empleado->observaciones" maxlength="10000" class="mt-6" />
        </section>

        <div class="flex flex-wrap gap-3 border-t border-border pt-6">
            <button type="submit" class="button-primary">{{ $editando ? 'Guardar cambios' : 'Registrar empleado' }}</button>
            <a class="button-secondary" href="{{ $editando ? route('organigrama.empleados.show', $empleado) : route('organigrama.empleados.index') }}">Cancelar</a>
        </div>
    </form>
</x-organigrama::layout>
