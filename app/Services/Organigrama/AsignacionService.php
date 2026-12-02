<?php

namespace App\Services\Organigrama;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Asignacion;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Puesto;
use App\Support\PeriodoVigencia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AsignacionService
{
    /** @param array<string, mixed> $datos */
    public function guardar(Asignacion $asignacion, array $datos): Asignacion
    {
        return DB::transaction(function () use ($asignacion, $datos) {
            if ($asignacion->exists) {
                $asignacion->refresh();
                foreach (['empleado_id', 'puesto_id'] as $campo) {
                    if (isset($datos[$campo]) && (int) $datos[$campo] !== $asignacion->{$campo}) {
                        throw ValidationException::withMessages([$campo => 'Para cambiar el ocupante o puesto, finalice la asignación y registre una nueva.']);
                    }
                }
            }

            $validos = Validator::make($datos + [
                'empleado_id' => $asignacion->empleado_id, 'puesto_id' => $asignacion->puesto_id,
            ], [
                'empleado_id' => ['required', 'integer', 'exists:empleados,id'],
                'puesto_id' => ['required', 'integer', 'exists:puestos,id'],
                'es_principal' => ['required', 'boolean'],
            ] + PeriodoVigencia::reglas())->validate();
            $periodo = new PeriodoVigencia($validos['fecha_inicio'], $validos['fecha_fin'] ?? null);
            $validos['fecha_fin'] = $periodo->fin;
            $cierre = $asignacion->fecha_fin?->toDateString() === $periodo->fin ? $asignacion->cerrada_en : null;
            $finVigente = $cierre?->subDay()->toDateString() ?? $periodo->fin;
            $empleado = Empleado::findOrFail((int) $validos['empleado_id']);
            $puesto = Puesto::with(['cargo', 'departamento'])->findOrFail((int) $validos['puesto_id']);

            if ($finVigente === null || $finVigente >= today()->toDateString()) {
                if ($empleado->estado !== EstadoRegistro::Activo) {
                    throw ValidationException::withMessages(['empleado_id' => 'Una asignación vigente o futura requiere un empleado activo.']);
                }
                if ($puesto->estado !== EstadoRegistro::Activo || $puesto->cargo->estado !== EstadoRegistro::Activo || $puesto->departamento->estado !== EstadoRegistro::Activo) {
                    throw ValidationException::withMessages(['puesto_id' => 'Una asignación vigente o futura requiere un puesto, cargo y departamento activos.']);
                }
            }

            if ($finVigente === null || $finVigente >= $periodo->inicio) {
                $coincidentes = Asignacion::coincidentesCon($periodo->inicio, $finVigente)->where('id', '<>', $asignacion->id ?? 0);
                if ((clone $coincidentes)->where('puesto_id', $puesto->id)->exists()) {
                    throw ValidationException::withMessages(['puesto_id' => 'El puesto ya tiene un ocupante durante parte del período indicado. Revise su historial y las reservas futuras.']);
                }
                if ($validos['es_principal'] && (clone $coincidentes)->where('empleado_id', $empleado->id)->where('es_principal', true)->exists()) {
                    throw ValidationException::withMessages(['es_principal' => 'El empleado ya tiene otro puesto principal en ese período. Revise su designación antes de continuar.']);
                }
            }

            $asignacion->cerrada_en = $cierre;
            $asignacion->fill($validos)->save();

            return $asignacion;
        }, 3);
    }
}
