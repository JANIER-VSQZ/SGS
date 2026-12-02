<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\Asignacion;
use App\Models\Organigrama\RelacionJerarquica;
use App\Support\PeriodoVigencia;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VigenciaService
{
    public function finalizar(Asignacion|RelacionJerarquica $registro, string $fecha): Asignacion|RelacionJerarquica
    {
        return DB::transaction(function () use ($registro, $fecha) {
            $registro->refresh();
            $periodo = new PeriodoVigencia($registro->fecha_inicio->toDateString(), $fecha);

            if ($registro->fecha_fin && $fecha > $registro->fecha_fin->toDateString()) {
                throw ValidationException::withMessages(['fecha_fin' => 'La finalización no puede extender un período ya cerrado. Utilice editar para corregir sus fechas.']);
            }

            $momento = now()->toImmutable();
            if ($fecha === $momento->toDateString()) {
                $registro->cerrada_en ??= $momento;
            } elseif ($registro->fecha_fin?->toDateString() !== $fecha) {
                $registro->cerrada_en = null;
            }

            // Shortening a period cannot introduce overlap or cycles. This also
            // permits resolving legacy records attached to inactive entities.
            $registro->update(['fecha_fin' => $periodo->fin]);

            return $registro;
        }, 3);
    }
}
