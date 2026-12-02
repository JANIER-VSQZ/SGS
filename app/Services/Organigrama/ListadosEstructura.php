<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\Asignacion;
use App\Models\Organigrama\RelacionJerarquica;
use Illuminate\Database\Eloquent\Builder;

class ListadosEstructura
{
    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Asignacion>
     */
    public function asignaciones(array $filtros): Builder
    {
        $query = Asignacion::with(['empleado', 'puesto.cargo', 'puesto.departamento']);
        foreach (['empleado_id', 'puesto_id'] as $campo) {
            if (! empty($filtros[$campo])) {
                $query->where($campo, $filtros[$campo]);
            }
        }
        $this->vigencia($query, $filtros);

        return $query->orderByDesc('fecha_inicio')->orderByDesc('id');
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<RelacionJerarquica>
     */
    public function relaciones(array $filtros): Builder
    {
        $query = RelacionJerarquica::with(['superior.cargo', 'superior.departamento', 'subordinado.cargo', 'subordinado.departamento']);
        if (! empty($filtros['puesto_id'])) {
            $query->where(fn (Builder $q) => $q->where('puesto_superior_id', $filtros['puesto_id'])->orWhere('puesto_subordinado_id', $filtros['puesto_id']));
        }
        if (! empty($filtros['tipo'])) {
            $query->where('tipo', $filtros['tipo']);
        }
        $this->vigencia($query, $filtros);

        return $query->orderByDesc('fecha_inicio')->orderByDesc('id');
    }

    /**
     * @param  Builder<Asignacion>|Builder<RelacionJerarquica>  $query
     * @param  array<string, mixed>  $filtros
     */
    private function vigencia(Builder $query, array $filtros): void
    {
        $fecha = $filtros['fecha'] ?? today()->toDateString();
        match ($filtros['vigencia'] ?? 'vigente') {
            'vigente' => $query->vigentesEn($fecha),
            'futura' => $query->where('fecha_inicio', '>', $fecha),
            'finalizada' => $query->finalizadasEn($fecha),
            default => null,
        };
    }
}
