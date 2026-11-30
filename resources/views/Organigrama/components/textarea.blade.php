@props(['name', 'label', 'value' => '', 'hint' => ''])
@php($current = old($name, $value))
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>
    <textarea {{ $attributes->except('class') }} class="form-input {{ $errors->has($name) ? 'border-red-500' : '' }}" id="{{ $name }}" name="{{ $name }}" rows="4" aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" aria-describedby="{{ $name }}-help">{{ is_scalar($current) ? $current : '' }}</textarea>
    <div id="{{ $name }}-help" class="mt-1 text-xs leading-relaxed">
        @error($name)<p class="text-destructive">{{ $message }}</p>@enderror
        @if($hint)<p class="text-muted-foreground">{{ $hint }}</p>@endif
    </div>
</div>
