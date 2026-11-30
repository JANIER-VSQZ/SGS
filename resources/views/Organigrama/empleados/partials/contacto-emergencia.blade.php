@php
    $nombre = "contactos_emergencia[{$indice}]";
    $clave = "contactos_emergencia.{$indice}";
    $telefonosContacto = array_filter((array) ($contacto['telefonos'] ?? []), 'is_array') ?: [[]];
@endphp

<fieldset class="grid gap-4 rounded-lg border border-border p-4 sm:grid-cols-2" data-repeater-item data-repeater-index="{{ $indice }}" data-contacto-emergencia>
    <legend class="px-1 font-medium text-foreground">{{ $titulo }}</legend>
    @if(isset($contacto['id']))
        <input type="hidden" name="{{ $nombre }}[id]" value="{{ $contacto['id'] }}">
    @endif
    <x-organigrama::input :name="$nombre.'[nombres]'" label="Nombres" :value="$contacto['nombres'] ?? ''" maxlength="100" />
    <x-organigrama::input :name="$nombre.'[apellidos]'" label="Apellidos" :value="$contacto['apellidos'] ?? ''" maxlength="100" />
    <x-organigrama::select :name="$nombre.'[parentesco_id]'" label="Parentesco" :options="$opcionesParentesco" :value="$contacto['parentesco_id'] ?? ''" placeholder="Seleccione un parentesco" />
    @include('organigrama::empleados.partials.residencia', ['prefijoClave' => $clave.'.', 'prefijoNombre' => $nombre, 'municipioId' => $contacto['municipio_residencia_id'] ?? null])
    @foreach(['id' => 'Contacto', 'nombres' => 'Nombres', 'apellidos' => 'Apellidos', 'parentesco_id' => 'Parentesco', 'observaciones' => 'Observaciones'] as $campo => $etiqueta)
        @error($clave.'.'.$campo)<p class="text-xs text-destructive sm:col-span-2">{{ $etiqueta }}. {{ $message }}</p>@enderror
    @endforeach

    <fieldset class="space-y-3 sm:col-span-2">
        <legend class="form-label">Teléfonos de emergencia</legend>
        <div class="space-y-3" data-contact-phone-list>
            @foreach($telefonosContacto as $indiceTelefono => $telefono)
                @include('organigrama::empleados.partials.telefono-contacto', compact('indiceTelefono', 'telefono'))
            @endforeach
        </div>
        @error($clave.'.telefonos')<p class="text-xs text-destructive">{{ $message }}</p>@enderror
        <template data-contact-phone-template>
            @include('organigrama::empleados.partials.telefono-contacto', ['indiceTelefono' => '__PHONE__', 'telefono' => []])
        </template>
        <button type="button" class="button-secondary" data-contact-phone-add>Agregar teléfono de emergencia</button>
    </fieldset>

    <x-organigrama::textarea :name="$nombre.'[observaciones]'" label="Observaciones" :value="$contacto['observaciones'] ?? ''" maxlength="10000" class="sm:col-span-2" />
    <button type="button" class="button-secondary justify-self-start" data-repeater-remove>Quitar contacto</button>
</fieldset>
