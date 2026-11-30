@props(['inicio', 'fin', 'fecha' => null])
@php
    $referencia = $fecha ?? today()->toDateString();
    $estado = $inicio->toDateString() > $referencia ? 'Futura' : (($fin && $fin->toDateString() < $referencia) ? 'Finalizada' : 'Vigente');
@endphp
<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $estado === 'Vigente' ? 'bg-green-soft text-green-ink' : ($estado === 'Futura' ? 'bg-yellow-soft text-foreground' : 'bg-background text-muted-foreground') }}">{{ $estado }}</span>
