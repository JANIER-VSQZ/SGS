@props(['type' => 'success'])

<div {{ $attributes->class([
    'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm',
    'border-secondary/35 bg-green-soft text-green-ink' => $type === 'success',
    'border-destructive/30 bg-destructive/10 text-red-900' => $type === 'error',
]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    <x-organigrama::icon :name="$type === 'error' ? 'info' : 'check'" />
    <div>{{ $slot }}</div>
</div>
