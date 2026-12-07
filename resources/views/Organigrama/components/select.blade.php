@props(['name', 'label', 'options' => [], 'value' => '', 'required' => false, 'placeholder' => 'Todos', 'hint' => '', 'searchable' => false, 'multiple' => false])
@php
    $field = str_replace(['[', ']'], ['.', ''], $name);
    $current = old($field, $value);
    $selected = $multiple
        ? array_map('strval', array_filter((array) $current, 'is_scalar'))
        : [$current instanceof BackedEnum ? (string) $current->value : (is_scalar($current) ? (string) $current : '')];
    $error = $errors->first($field) ?: ($multiple ? $errors->first($field.'.*') : '');
@endphp
<div {{ $attributes->only('class') }} @if($searchable) data-combobox @endif>
    <label for="{{ $name }}" class="form-label">{{ $label }} @if($required)<span class="text-green-ink" aria-hidden="true">*</span>@endif</label>
    <select {{ $attributes->except('class') }} class="form-input {{ $error ? 'border-red-500' : '' }}" id="{{ $name }}" name="{{ $multiple ? $name.'[]' : $name }}" @required($required) @if($multiple) multiple @endif aria-invalid="{{ $error ? 'true' : 'false' }}" aria-describedby="{{ $name }}-help">
        @unless($multiple)<option value="">{{ $placeholder }}</option>@endunless
        @foreach($options as $key => $text)<option value="{{ $key }}" @selected(in_array((string) $key, $selected, true))>{{ $text }}</option>@endforeach
    </select>
    @if($searchable)
        <div class="relative" data-combobox-control hidden>
            <input type="text" id="{{ $name }}-buscar" class="form-input pr-9 {{ $error ? 'border-red-500' : '' }}"
                placeholder="{{ $placeholder }}" autocomplete="off" spellcheck="false" role="combobox"
                aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $name }}-opciones"
                aria-invalid="{{ $error ? 'true' : 'false' }}" aria-describedby="{{ $name }}-help">
            <x-organigrama::icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
            <div class="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-y-auto rounded-lg border border-border bg-card p-1 shadow-lg" data-combobox-menu hidden>
                <ul id="{{ $name }}-opciones" role="listbox" aria-label="{{ $label }}" @if($multiple) aria-multiselectable="true" @endif></ul>
                <p class="px-3 py-2 text-sm text-muted-foreground" role="status" data-combobox-empty hidden>Sin coincidencias</p>
            </div>
        </div>
        @if($multiple)
            <div class="mt-2 flex flex-wrap items-start justify-between gap-2 text-sm" data-combobox-selection hidden>
                <p class="min-w-0 flex-1 wrap-anywhere text-muted-foreground" role="status" data-combobox-summary></p>
                <button type="button" class="text-link shrink-0 text-sm" data-combobox-clear hidden>Quitar selección</button>
            </div>
        @endif
    @endif
    <div id="{{ $name }}-help" class="mt-1 text-xs leading-relaxed">
        @if($error)<p class="text-destructive">{{ $error }}</p>@endif
        @if($hint)<p class="text-muted-foreground">{{ $hint }}</p>@endif
    </div>
</div>
