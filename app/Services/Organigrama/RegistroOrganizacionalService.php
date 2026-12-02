<?php

namespace App\Services\Organigrama;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Cargo;
use App\Models\Organigrama\Departamento;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Puesto;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistroOrganizacionalService
{
    public function __construct(private GeneradorCodigoUnico $codigos) {}

    /** @param array<string, mixed> $datos */
    public function guardar(Empleado|Departamento|Cargo|Puesto $registro, array $datos): Empleado|Departamento|Cargo|Puesto
    {
        return DB::transaction(function () use ($registro, $datos) {
            if ($registro->exists) {
                $registro->refresh();
            }

            if ($registro instanceof Departamento || $registro instanceof Puesto) {
                // Codes belong to the system, including when an old or modified
                // client submits a value. Existing identifiers remain unchanged.
                unset($datos['codigo']);
            }

            $estado = isset($datos['estado']) ? EstadoRegistro::from($datos['estado']) : $registro->estado;

            if ($registro->exists && $registro->estado !== $estado && $estado === EstadoRegistro::Inactivo) {
                $this->validarDesactivacion($registro);
            }

            $registro->fill($datos);

            if ($registro instanceof Puesto && $estado === EstadoRegistro::Activo) {
                foreach (['cargo', 'departamento'] as $relacion) {
                    if ($registro->{$relacion}()->first()?->estado !== EstadoRegistro::Activo) {
                        throw ValidationException::withMessages([
                            $relacion.'_id' => 'Un puesto activo debe pertenecer a un cargo y departamento activos.',
                        ]);
                    }
                }
            }

            if (! $registro->exists && ($registro instanceof Departamento || $registro instanceof Puesto)) {
                $registro->codigo = $this->codigos->generar($registro);
            }

            $registro->save();

            return $registro;
        }, 3);
    }

    private function validarDesactivacion(Empleado|Departamento|Cargo|Puesto $registro): void
    {
        $hoy = today()->toDateString();

        if ($registro instanceof Empleado && $registro->asignaciones()->pendientesEn($hoy)->exists()) {
            throw ValidationException::withMessages(['estado' => 'Finalice primero las asignaciones vigentes o futuras del empleado. Su historial finalizado se conservará.']);
        }

        if (($registro instanceof Departamento || $registro instanceof Cargo) && $registro->puestos()->activos()->exists()) {
            throw ValidationException::withMessages(['estado' => 'Desactive primero los puestos activos asociados a este registro.']);
        }

        if ($registro instanceof Puesto) {
            if ($registro->relacionesComoSuperior()->pendientesEn($hoy)->exists()) {
                throw ValidationException::withMessages(['estado' => 'Finalice primero las relaciones vigentes o futuras con los puestos subordinados.']);
            }

            if ($registro->asignaciones()->pendientesEn($hoy)->exists()) {
                throw ValidationException::withMessages(['estado' => 'Finalice primero las asignaciones vigentes o futuras del puesto.']);
            }
        }
    }
}
