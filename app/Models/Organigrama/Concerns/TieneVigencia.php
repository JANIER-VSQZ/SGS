<?php

namespace App\Models\Organigrama\Concerns;

use App\Casts\Fecha;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;

trait TieneVigencia
{
    public function ultimoDiaVigente(): ?CarbonImmutable
    {
        return $this->cerrada_en?->startOfDay()->subDay() ?? $this->fecha_fin;
    }

    public function scopeVigentesEn(Builder $query, DateTimeInterface|string $fecha): void
    {
        $dia = (new Fecha)->set($this, 'fecha', $fecha, []);

        $query->where($query->qualifyColumn('fecha_inicio'), '<=', $dia)
            ->pendientesEn($dia);
    }

    public function scopeVigentes(Builder $query): void
    {
        $query->vigentesEn(today());
    }

    public function scopeCoincidentesCon(Builder $query, string $inicio, ?string $fin): void
    {
        $columnaInicio = $query->qualifyColumn('fecha_inicio');
        $columnaFin = $this->columnaFinVigencia($query);

        $query->where($columnaInicio, '<=', $fin ?? '9999-12-31')
            ->pendientesEn($inicio)
            ->where(fn (Builder $periodo) => $periodo->whereNull($columnaFin)->orWhereColumn($columnaFin, '>=', $columnaInicio));
    }

    public function scopePendientesEn(Builder $query, string $fecha): void
    {
        $fin = $this->columnaFinVigencia($query);
        $query->where(fn (Builder $periodo) => $periodo->whereNull($fin)->orWhere($fin, '>=', $fecha));
    }

    public function scopeFinalizadasEn(Builder $query, string $fecha): void
    {
        $query->where($this->columnaFinVigencia($query), '<', $fecha);
    }

    protected function columnaFinVigencia(Builder $query): Expression
    {
        $grammar = $query->getQuery()->getGrammar();
        $fin = $grammar->wrap($query->qualifyColumn('fecha_fin'));
        $cierre = $grammar->wrap($query->qualifyColumn('cerrada_en'));
        $restarDia = match ($query->getQuery()->getConnection()->getDriverName()) {
            'mysql' => "DATE_SUB({$fin}, INTERVAL 1 DAY)",
            default => "date({$fin}, '-1 day')",
        };

        return new Expression("CASE WHEN {$cierre} IS NULL THEN {$fin} ELSE {$restarDia} END");
    }
}
