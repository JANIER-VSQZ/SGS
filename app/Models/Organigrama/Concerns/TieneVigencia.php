<?php

namespace App\Models\Organigrama\Concerns;

use App\Casts\Fecha;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;

trait TieneVigencia
{
    public function ultimoDiaVigente(): ?CarbonImmutable
    {
        return $this->cerrada_en?->startOfDay()->subDay() ?? $this->fecha_fin;
    }

    /** @param Builder<static> $query */
    public function scopeVigentesEn(Builder $query, DateTimeInterface|string $fecha): void
    {
        $dia = (new Fecha)->set($this, 'fecha', $fecha, []);

        $query->where($query->qualifyColumn('fecha_inicio'), '<=', $dia);
        $this->scopePendientesEn($query, $dia);
    }

    /** @param Builder<static> $query */
    public function scopeVigentes(Builder $query): void
    {
        $this->scopeVigentesEn($query, today());
    }

    /** @param Builder<static> $query */
    public function scopeCoincidentesCon(Builder $query, string $inicio, ?string $fin): void
    {
        $columnaInicio = $query->qualifyColumn('fecha_inicio');
        $columnaFin = $query->qualifyColumn('fecha_fin');
        $cierre = $query->qualifyColumn('cerrada_en');

        $query->where($columnaInicio, '<=', $fin ?? '9999-12-31');
        $this->scopePendientesEn($query, $inicio);

        $query->where(fn (Builder $periodo) => $periodo->whereNull($columnaFin)
            ->orWhereColumn($columnaFin, '>', $columnaInicio)
            ->orWhere(fn (Builder $sinCierre) => $sinCierre->whereNull($cierre)->whereColumn($columnaFin, $columnaInicio)));
    }

    /** @param Builder<static> $query */
    public function scopePendientesEn(Builder $query, string $fecha): void
    {
        $fin = $query->qualifyColumn('fecha_fin');
        $cierre = $query->qualifyColumn('cerrada_en');

        $query->where(fn (Builder $periodo) => $periodo->whereNull($fin)
            ->orWhere($fin, '>', $fecha)
            ->orWhere(fn (Builder $sinCierre) => $sinCierre->whereNull($cierre)->where($fin, $fecha)));
    }

    /** @param Builder<static> $query */
    public function scopeFinalizadasEn(Builder $query, string $fecha): void
    {
        $fin = $query->qualifyColumn('fecha_fin');
        $cierre = $query->qualifyColumn('cerrada_en');

        $query->where(fn (Builder $periodo) => $periodo->where($fin, '<', $fecha)
            ->orWhere(fn (Builder $cerrado) => $cerrado->whereNotNull($cierre)->where($fin, $fecha)));
    }
}
