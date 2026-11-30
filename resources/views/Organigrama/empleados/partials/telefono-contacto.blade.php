@php
    $nombreTelefono = "{$nombre}[telefonos][{$indiceTelefono}]";
    $claveTelefono = "{$clave}.telefonos.{$indiceTelefono}";
    $idTelefono = "contacto-{$indice}-telefono-{$indiceTelefono}";
@endphp

<div class="grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-start" data-contact-phone-row data-repeater-index="{{ $indiceTelefono }}">
    <div>
        <label for="{{ $idTelefono }}" class="form-label">Número</label>
        <input type="tel" id="{{ $idTelefono }}" name="{{ $nombreTelefono }}[numero]" value="{{ $telefono['numero'] ?? '' }}"
            maxlength="25" class="form-input" aria-invalid="{{ $errors->has($claveTelefono.'.numero') ? 'true' : 'false' }}"
            aria-describedby="{{ $idTelefono }}-error">
        <p id="{{ $idTelefono }}-error" class="mt-1 text-xs text-destructive">@error($claveTelefono.'.numero'){{ $message }}@enderror</p>
    </div>
    <div class="sm:pt-7">
        <label class="flex items-center gap-2 text-sm text-foreground">
            <input type="checkbox" name="{{ $nombreTelefono }}[es_principal]" value="1"
                @checked(filter_var($telefono['es_principal'] ?? false, FILTER_VALIDATE_BOOLEAN))
                class="size-4 accent-green-dark" data-contact-phone-primary aria-describedby="{{ $idTelefono }}-principal-error">
            Principal
        </label>
        <p id="{{ $idTelefono }}-principal-error" class="mt-1 text-xs text-destructive">@error($claveTelefono.'.es_principal'){{ $message }}@enderror</p>
    </div>
    <button type="button" class="button-secondary justify-self-start sm:mt-5" data-contact-phone-remove>Quitar teléfono</button>
</div>
