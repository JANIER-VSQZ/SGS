<?php

namespace App\Models\Solicitudes\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait FiltraPorActivo
{
    /** @param Builder<static> $query */
    public function scopeActivos(Builder $query): void
    {
        $query->where($query->qualifyColumn('activo'), true);
    }

    /** @param Builder<static> $query */
    public function scopeInactivos(Builder $query): void
    {
        $query->where($query->qualifyColumn('activo'), false);
    }
}
