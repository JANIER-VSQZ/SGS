@props(['state'])
@php($value = $state instanceof BackedEnum ? $state->value : $state)
<span {{ $attributes->class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-green-soft text-green-ink' => $value === 'activo', 'bg-background text-muted-foreground' => $value !== 'activo']) }}>{{ $value === 'activo' ? 'Activo' : 'Inactivo' }}</span>
