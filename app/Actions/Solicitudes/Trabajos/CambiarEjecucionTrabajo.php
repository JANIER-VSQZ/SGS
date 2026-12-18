<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\HistorialService;
use App\Services\Solicitudes\Trabajos\AvisosTrabajo;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CambiarEjecucionTrabajo
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private readonly HistorialService $historial,
        private readonly AvisosTrabajo $avisos,
    ) {}

    public function execute(
        TrabajoComunicacional $trabajo,
        User $actor,
        Ejecucion $destino,
        int $version,
        ?string $motivo = null,
    ): void {
        DB::transaction(function () use ($trabajo, $actor, $destino, $version, $motivo): void {
            $actorActual = User::query()->lockForUpdate()->findOrFail($actor->id);

            $iniciativa = IniciativaComunicacional::query()
                ->lockForUpdate()->findOrFail($trabajo->iniciativa_id);

            $trabajo = $iniciativa->trabajos()
                ->lockForUpdate()->findOrFail($trabajo->id);

            Gate::forUser($actorActual)->authorize(
                $destino === Ejecucion::CANCELADO ? 'cancelar' : 'ejecutar',
                $trabajo,
            );

            if ((int) $iniciativa->historial()->max('id') !== $version) {
                throw ValidationException::withMessages([
                    'version' => 'La iniciativa cambió. Recarga el trabajo antes de guardar.',
                ]);
            }

            $anterior = $trabajo->estado_ejecucion;

            [$accion, $descripcion] = match ([$anterior, $destino]) {
                [Ejecucion::SIN_INICIAR, Ejecucion::EN_CURSO] => ['trabajo_iniciado', 'Se inició el trabajo.'],
                [Ejecucion::EN_CURSO, Ejecucion::EN_PAUSA] => ['trabajo_pausado', 'Se pausó el trabajo.'],
                [Ejecucion::EN_PAUSA, Ejecucion::EN_CURSO] => ['trabajo_reanudado', 'Se reanudó el trabajo.'],
                [Ejecucion::EN_CURSO, Ejecucion::TERMINADO] => ['trabajo_finalizado', 'Se finalizó el trabajo.'],
                [Ejecucion::SIN_INICIAR, Ejecucion::CANCELADO],
                [Ejecucion::EN_CURSO, Ejecucion::CANCELADO],
                [Ejecucion::EN_PAUSA, Ejecucion::CANCELADO] => ['trabajo_cancelado', 'Se canceló el trabajo.'],
                default => throw ValidationException::withMessages([
                    'estado_ejecucion' => 'El estado actual del trabajo no permite esa transición.',
                ]),
            };

            $campos = [
                'estado_ejecucion', 'fecha_inicio_real', 'fecha_finalizacion',
                'fecha_cancelacion', 'cancelado_por', 'motivo_cancelacion',
            ];

            $antes = Arr::only($trabajo->getAttributes(), $campos);
            $fecha = now()->startOfSecond();

            if ($anterior === Ejecucion::SIN_INICIAR && $destino === Ejecucion::EN_CURSO) {
                $trabajo->fecha_inicio_real = $fecha;
            }

            if ($destino === Ejecucion::TERMINADO) {
                $inicioReal = $trabajo->fecha_inicio_real;

                if ($inicioReal === null || $fecha->lt($inicioReal)) {
                    throw ValidationException::withMessages([
                        'estado_ejecucion' => 'El trabajo necesita una fecha de inicio real válida para finalizar.',
                    ]);
                }

                if (! $trabajo->entregables()->exists()) {
                    throw ValidationException::withMessages([
                        'estado_ejecucion' => 'Registra al menos un entregable antes de finalizar el trabajo.',
                    ]);
                }

                $trabajo->fecha_finalizacion = $fecha;
            }

            if ($destino === Ejecucion::CANCELADO) {
                $motivo = trim($motivo ?? '');

                if ($motivo === '') {
                    throw ValidationException::withMessages([
                        'motivo' => 'Indica el motivo de cancelación.',
                    ]);
                }

                $trabajo->marcarCancelado($actorActual, $fecha, $motivo);
            } else {
                $trabajo->estado_ejecucion = $destino;
            }

            $cambios = Arr::only($trabajo->getDirty(), $campos);

            if (! $trabajo->save()) {
                throw new RuntimeException('No se pudo guardar el estado del trabajo.');
            }

            $this->historial->registrarTrabajo(
                trabajo: $trabajo,
                usuario: $actorActual,
                accion: $accion,
                descripcion: $descripcion,
                valoresAnteriores: Arr::only($antes, array_keys($cambios)),
                valoresNuevos: $cambios,
            );

            $this->avisos->notificarCierre($trabajo, $iniciativa);
        });
    }
}
