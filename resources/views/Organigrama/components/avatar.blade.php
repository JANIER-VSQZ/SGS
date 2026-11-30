@props(['empleado'])
<span {{ $attributes->class(['inline-flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-green-soft text-sm font-semibold text-green-ink']) }}>
    @if($empleado->fotografia)
        <img src="{{ route('organigrama.empleados.fotografia', $empleado) }}" alt="Fotografía de {{ $empleado->nombre_completo }}" class="h-full w-full object-cover" loading="lazy">
    @else
        <span aria-hidden="true">{{ mb_substr($empleado->nombres, 0, 1).mb_substr($empleado->apellidos, 0, 1) }}</span>
    @endif
</span>
