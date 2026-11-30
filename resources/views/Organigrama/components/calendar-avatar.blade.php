@props(['evento'])
@php
    $iniciales = collect(preg_split('/\s+/u', trim($evento['nombre'])) ?: [])->filter()->take(2)
        ->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))->implode('');
@endphp
<span {{ $attributes->class(['calendar-avatar']) }} aria-hidden="true">
    {{ $iniciales }}
    @if($evento['fotografia_url'] ?? null)
        <img src="{{ $evento['fotografia_url'] }}" alt="" loading="lazy" data-calendar-avatar>
    @endif
</span>
