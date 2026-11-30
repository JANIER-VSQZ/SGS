@props(['name', 'label', 'type' => 'text', 'value' => '', 'required' => false, 'hint' => ''])
@php($current = old($name, $value))
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="form-label">{{ $label }} @if($required)<span class="text-green-ink" aria-hidden="true">*</span>@endif</label>
    <input {{ $attributes->except('class') }} class="form-input {{ $errors->has($name) ? 'border-red-500' : '' }}" type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ is_scalar($current) ? $current : '' }}" @required($required) aria-invalid="{{ $errors->has($name) ? 'true' : 'false' }}" aria-describedby="{{ $name }}-help">
    <div id="{{ $name }}-help" class="mt-1 text-xs leading-relaxed">
        @error($name)<p class="text-destructive">{{ $message }}</p>@enderror
        @if($hint)<p class="text-muted-foreground">{{ $hint }}</p>@endif
    </div>
</div>
