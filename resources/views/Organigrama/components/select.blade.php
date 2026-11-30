@props(['name', 'label', 'options' => [], 'value' => '', 'required' => false, 'placeholder' => 'Todos', 'hint' => '', 'searchable' => false])
@php
    $current = old($name, $value);
    $current = $current instanceof BackedEnum ? $current->value : (is_scalar($current) ? (string) $current : '');
@endphp
<div {{ $attributes->only('class') }} @if($searchable) data-combobox @endif>
    <label for="{{ $name }}" class="form-label">{{ $label }} @if($required)<span class="text-green-ink" aria-hidden="true">*</span>@endif</label>
    <select {{ $attributes->except('class') }} class="form-input {{ $errors->has($name) ? 'border-red-500' : '' }}" id="{{ $name }}" name="{{ $name }}" @required($required) aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" aria-describedby="{{ $name }}-help">
        <option value="">{{ $placeholder }}</option>
        @foreach($options as $key => $text)<option value="{{ $key }}" @selected((string) $key === (string) $current)>{{ $text }}</option>@endforeach
    </select>
    @if($searchable)
        <div class="relative" data-combobox-control hidden>
            <input type="text" id="{{ $name }}-buscar" class="form-input pr-9 {{ $errors->has($name) ? 'border-red-500' : '' }}"
                placeholder="{{ $placeholder }}" autocomplete="off" spellcheck="false" role="combobox"
                aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $name }}-opciones"
                aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" aria-describedby="{{ $name }}-help">
            <x-organigrama::icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
            <div class="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-y-auto rounded-lg border border-border bg-card p-1 shadow-lg" data-combobox-menu hidden>
                <ul id="{{ $name }}-opciones" role="listbox" aria-label="{{ $label }}"></ul>
                <p class="px-3 py-2 text-sm text-muted-foreground" role="status" data-combobox-empty hidden>Sin coincidencias</p>
            </div>
        </div>
    @endif
    <div id="{{ $name }}-help" class="mt-1 text-xs leading-relaxed">
        @error($name)<p class="text-destructive">{{ $message }}</p>@enderror
        @if($hint)<p class="text-muted-foreground">{{ $hint }}</p>@endif
    </div>
</div>
