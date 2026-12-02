<?php

namespace App\Services\Organigrama;

use App\Models\Organigrama\Cargo;
use App\Models\Organigrama\Departamento;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Puesto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class ListadosAdministrativos
{
    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Empleado>
     */
    public function empleados(array $filtros): Builder
    {
        $query = Empleado::with(['correos' => fn (HasMany $correos) => $correos->orderByDesc('es_principal')->orderBy('id'),
            'asignacionesVigentes.puesto.cargo', 'asignacionesVigentes.puesto.departamento']);
        $this->estado($query, $filtros);

        if ($texto = $this->patron($filtros)) {
            $nombreCompleto = DB::connection()->getDriverName() === 'mysql'
                ? "CONCAT(nombres, ' ', apellidos)"
                : "(nombres || ' ' || apellidos)";
            $query->whereRaw("{$nombreCompleto} LIKE ? ESCAPE '!'", [$texto]);
        }

        if (! empty($filtros['departamento_id']) || ! empty($filtros['puesto_id'])) {
            $query->whereHas('asignaciones', function (Builder $asignacion) use ($filtros) {
                $asignacion->vigentes();

                if (! empty($filtros['puesto_id'])) {
                    $asignacion->where('puesto_id', $filtros['puesto_id']);
                }
                if (! empty($filtros['departamento_id'])) {
                    $asignacion->whereHas('puesto', fn (Builder $puesto) => $puesto->where('departamento_id', $filtros['departamento_id']));
                }
            });
        }

        return $query->orderBy('apellidos')->orderBy('nombres')->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Departamento>
     */
    public function departamentos(array $filtros): Builder
    {
        $query = Departamento::withCount('puestos');
        $this->estado($query, $filtros);

        if ($texto = $this->patron($filtros)) {
            $query->where(fn (Builder $q) => $q->whereRaw("nombre LIKE ? ESCAPE '!'", [$texto])
                ->orWhereRaw("codigo LIKE ? ESCAPE '!'", [$texto]));
        }

        return $query->orderBy('nombre')->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Cargo>
     */
    public function cargos(array $filtros): Builder
    {
        $query = Cargo::withCount('puestos');
        $this->estado($query, $filtros);

        if ($texto = $this->patron($filtros)) {
            $query->whereRaw("nombre LIKE ? ESCAPE '!'", [$texto]);
        }

        return $query->orderBy('nombre')->orderBy('id');
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Puesto>
     */
    public function puestos(array $filtros): Builder
    {
        $query = Puesto::with(['cargo', 'departamento', 'asignacionVigente.empleado']);
        $this->estado($query, $filtros);

        foreach (['cargo_id', 'departamento_id'] as $campo) {
            if (! empty($filtros[$campo])) {
                $query->where($campo, $filtros[$campo]);
            }
        }
        if (($filtros['ocupacion'] ?? null) === 'ocupado') {
            $query->whereHas('asignacionVigente');
        } elseif (($filtros['ocupacion'] ?? null) === 'vacante') {
            $query->whereDoesntHave('asignacionVigente');
        }
        if ($texto = $this->patron($filtros)) {
            $query->where(fn (Builder $q) => $q->whereRaw("codigo LIKE ? ESCAPE '!'", [$texto])
                ->orWhereHas('cargo', fn (Builder $cargo) => $cargo->whereRaw("nombre LIKE ? ESCAPE '!'", [$texto])));
        }

        return $query->orderBy('codigo')->orderBy('id');
    }

    /**
     * @param  Builder<Empleado>|Builder<Departamento>|Builder<Cargo>|Builder<Puesto>  $query
     * @param  array<string, mixed>  $filtros
     */
    private function estado(Builder $query, array $filtros): void
    {
        if (! empty($filtros['estado'])) {
            $query->where('estado', $filtros['estado']);
        }
    }

    /** @param array<string, mixed> $filtros */
    private function patron(array $filtros): ?string
    {
        $texto = trim($filtros['q'] ?? '');

        return $texto === '' ? null : '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $texto).'%';
    }
}
