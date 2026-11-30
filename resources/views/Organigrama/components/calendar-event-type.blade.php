@props(['evento'])
<span @class(['inline-flex rounded px-1.5 py-0.5 text-xs font-medium', 'bg-yellow-soft text-foreground' => $evento['tipo'] === 'aniversario', 'bg-green-soft text-green-ink' => $evento['tipo'] === 'cumpleanos'])>{{ $evento['etiqueta'] }}</span>
