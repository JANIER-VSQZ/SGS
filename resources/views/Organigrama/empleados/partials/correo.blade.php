<fieldset class="grid gap-4 rounded-lg border border-border p-4 sm:grid-cols-[1fr_12rem_auto_auto] sm:items-end" data-repeater-item data-repeater-index="{{ $indice }}">
    @if($ordinal !== null)
        <legend class="sr-only">Correo {{ $ordinal }}</legend>
    @endif
    <x-organigrama::input type="email" name="correos[{{ $indice }}][correo]" label="Correo" :value="$correo['correo'] ?? ''" maxlength="254" autocomplete="email" />
    <x-organigrama::select name="correos[{{ $indice }}][tipo]" label="Tipo" :options="['personal' => 'Personal', 'institucional' => 'Institucional']" :value="$correo['tipo'] ?? 'personal'" placeholder="Seleccione" />
    <label class="flex items-center gap-2 pb-2 text-sm text-foreground"><input type="checkbox" name="correos[{{ $indice }}][es_principal]" value="1" @checked(filter_var($correo['es_principal'] ?? false, FILTER_VALIDATE_BOOLEAN)) class="size-4 accent-green-dark"> Principal</label>
    <button type="button" class="button-secondary" data-repeater-remove>Quitar</button>
</fieldset>
