<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\Cargo;
use App\Models\Organigrama\Departamento;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Puesto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class OpcionesAdministrativas
{
    /** @return Collection<int, string> */
    public function departamentos(bool $soloActivos = false, ?int $incluir = null): Collection
    {
        return $this->catalogo(Departamento::query(), $soloActivos, $incluir);
    }

    /** @return Collection<int, string> */
    public function cargos(bool $soloActivos = false, ?int $incluir = null): Collection
    {
        return $this->catalogo(Cargo::query(), $soloActivos, $incluir);
    }

    /** @return Collection<int, non-falsy-string> */
    public function puestos(bool $soloVacantes = false): Collection
    {
        return Puesto::with(['cargo', 'departamento', 'asignacionVigente.empleado'])
            ->when($soloVacantes, fn (Builder $query) => $query->activos()->whereDoesntHave('asignacionVigente'))
            ->orderBy('codigo')->get()
            ->mapWithKeys(function (Puesto $puesto): array {
                $ocupante = $puesto->asignacionVigente?->empleado->nombre_completo ?? 'Sin ocupante';
                $estado = $puesto->estado->value === 'inactivo' ? ' (inactivo)' : '';

                return [$puesto->id => implode(' · ', [$puesto->cargo->nombre, $puesto->departamento->nombre, $ocupante]).$estado];
            });
    }

    /** @return Collection<int, string> */
    public function empleados(): Collection
    {
        return Empleado::orderBy('id')->get()
            ->sortBy(function (Empleado $empleado): string {
                $nombre = Str::lower($empleado->nombre_completo);

                // La ñ se ordena después de la n, incluso al quitar los acentos.
                return Str::ascii(str_replace(['ñ', "n\u{0303}"], 'n~', $nombre));
            }, SORT_STRING)
            ->mapWithKeys(fn (Empleado $empleado) => [$empleado->id => $empleado->nombre_completo.($empleado->estado->value === 'inactivo' ? ' (inactivo)' : '')]);
    }

    /**
     * @param  Builder<Cargo>|Builder<Departamento>  $query
     * @return Collection<int, string>
     */
    private function catalogo(Builder $query, bool $soloActivos, ?int $incluir): Collection
    {
        if ($soloActivos) {
            $query->where(fn (Builder $q) => $q->activos()->orWhere('id', $incluir));
        }

        return $query->orderBy('nombre')->get()->mapWithKeys(fn ($registro) => [
            $registro->id => $registro->nombre.($registro->estado->value === 'inactivo' ? ' (inactivo)' : ''),
        ]);
    }
}
