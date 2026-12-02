<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\Departamento;
use App\Models\Organigrama\Puesto;
use App\Models\Organigrama\RelacionJerarquica;
use App\Support\PeriodoVigencia;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ConsultaEstructuraService
{
    /** @return array{fecha: string, departamento: Departamento|null, puestos: Collection<int, Puesto>, todos: Collection<int, Puesto>, relaciones: Collection<int, RelacionJerarquica>} */
    public function consultar(string $fecha, ?int $departamentoId = null, ?int $puestoEnfocadoId = null): array
    {
        new PeriodoVigencia($fecha, $fecha);

        // Load one consistent snapshot. Rendering and photo checks occur after
        // this short transaction, which performs no writes.
        return DB::transaction(function () use ($fecha, $departamentoId, $puestoEnfocadoId) {
            $relaciones = RelacionJerarquica::vigentesEn($fecha)->orderBy('id')->get();
            $extremos = $relaciones->pluck('puesto_superior_id')->merge($relaciones->pluck('puesto_subordinado_id'))->unique();

            $consulta = Puesto::with([
                'cargo:id,nombre', 'departamento:id,nombre',
                'asignaciones' => fn (HasMany $q) => $q->vigentesEn($fecha)->with('empleado:id,nombres,apellidos,estado,fotografia'),
            ])->where(function (Builder $q) use ($fecha) {
                // Backdated records can establish existence before created_at:
                // imported history must still be visible on its actual dates.
                $q->whereDate('created_at', '<=', $fecha)
                    ->orWhereHas('asignaciones', fn (Builder $a) => $a->where('fecha_inicio', '<=', $fecha))
                    ->orWhereHas('relacionesComoSuperior', fn (Builder $r) => $r->where('fecha_inicio', '<=', $fecha))
                    ->orWhereHas('relacionesComoSubordinado', fn (Builder $r) => $r->where('fecha_inicio', '<=', $fecha));
            });

            if ($fecha >= today()->toDateString()) {
                $consulta->where(fn (Builder $q) => $q->activos()->orWhereIn('id', $extremos)
                    ->orWhereHas('asignaciones', fn (Builder $a) => $a->vigentesEn($fecha))
                    ->when($puestoEnfocadoId !== null, fn (Builder $q) => $q->orWhere('id', $puestoEnfocadoId)));
            }

            // Historical views keep currently inactive positions; only current
            // states are stored, so a former state must not be invented.
            $todos = $consulta->orderBy('codigo')->orderBy('id')->get()->keyBy('id');
            $relaciones = $relaciones->filter(fn (RelacionJerarquica $r) => $todos->has($r->puesto_superior_id) && $todos->has($r->puesto_subordinado_id));
            $visibles = $departamentoId === null ? $todos : $todos->where('departamento_id', $departamentoId);

            return [
                'fecha' => $fecha,
                'departamento' => $departamentoId === null ? null : Departamento::findOrFail($departamentoId),
                'puestos' => $visibles,
                'todos' => $todos,
                'relaciones' => $relaciones,
            ];
        });
    }
}
