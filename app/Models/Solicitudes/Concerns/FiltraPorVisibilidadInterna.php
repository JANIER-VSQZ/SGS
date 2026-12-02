<?php

namespace App\Models\Solicitudes\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait FiltraPorVisibilidadInterna
{
    /** @param Builder<static> $query */
    public function scopeInternos(Builder $query): void
    {
        $query->where($query->qualifyColumn('es_interno'), true);
    }

    /** @param Builder<static> $query */
    public function scopeNoInternos(Builder $query): void
    {
        $query->where($query->qualifyColumn('es_interno'), false);
    }
}
