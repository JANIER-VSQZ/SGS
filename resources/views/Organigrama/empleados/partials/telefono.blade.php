<fieldset class="grid gap-4 rounded-lg border border-border p-4 sm:grid-cols-[1fr_auto_auto] sm:items-end" data-repeater-item data-repeater-index="{{ $indice }}">
    <x-organigrama::input type="tel" name="telefonos[{{ $indice }}][numero]" label="Número" :value="$telefono['numero'] ?? ''" maxlength="25" autocomplete="tel" />
    <label class="flex items-center gap-2 pb-2 text-sm text-foreground"><input type="checkbox" name="telefonos[{{ $indice }}][es_principal]" value="1" @checked(filter_var($telefono['es_principal'] ?? false, FILTER_VALIDATE_BOOLEAN)) class="size-4 accent-green-dark"> Principal</label>
    <button type="button" class="button-secondary" data-repeater-remove>Quitar</button>
</fieldset>
