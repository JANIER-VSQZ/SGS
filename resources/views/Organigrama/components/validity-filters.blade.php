@props(['filtros'])
<x-organigrama::input type="date" name="fecha" label="Fecha de referencia" :value="$filtros['fecha'] ?? today()->toDateString()" min="0001-01-01" />
<x-organigrama::select name="vigencia" label="Vigencia en esa fecha" :options="['vigente' => 'Vigentes', 'futura' => 'Futuras', 'finalizada' => 'Finalizadas', 'todas' => 'Todo el historial']" :value="$filtros['vigencia'] ?? 'vigente'" placeholder="Vigentes" />
