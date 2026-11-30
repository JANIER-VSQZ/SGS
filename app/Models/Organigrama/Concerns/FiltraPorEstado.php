<?php

namespace App\Models\Organigrama\Concerns;

use App\Enums\EstadoRegistro;
use Illuminate\Database\Eloquent\Builder;

trait FiltraPorEstado
{
    public function scopeActivos(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado'), EstadoRegistro::Activo->value);
    }

    public function scopeInactivos(Builder $query): void
    {
        $query->where($query->qualifyColumn('estado'), EstadoRegistro::Inactivo->value);
    }
}
