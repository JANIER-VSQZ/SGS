<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\HistorialService;
use App\Services\Solicitudes\Trabajos\AvisosTrabajo;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class GuardarProgramacionTrabajo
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
        int $version,
        ?int $prioridadId,
        ?string $inicioProgramado,
        ?string $entregaAcordada,
        ?string $indicacionesInternas,
    ): void {
        DB::transaction(function () use ($trabajo, $actor, $version, $prioridadId, $inicioProgramado, $entregaAcordada, $indicacionesInternas): void {
            $actorActual = User::query()->lockForUpdate()->findOrFail($actor->id);

            $iniciativa = IniciativaComunicacional::query()
                ->lockForUpdate()->findOrFail($trabajo->iniciativa_id);

            $trabajo = $iniciativa->trabajos()
                ->lockForUpdate()->findOrFail($trabajo->id);

            Gate::forUser($actorActual)->authorize('gestionar', $trabajo);

            if ((int) $iniciativa->historial()->max('id') !== $version) {
                throw ValidationException::withMessages([
                    'version' => 'La iniciativa cambió. Recarga el trabajo antes de guardar.',
                ]);
            }

            if (! $iniciativa->trabajos()->disponiblesParaEjecucion()->whereKey($trabajo->id)->exists()) {
                throw ValidationException::withMessages([
                    'trabajo' => 'El trabajo ya no admite cambios de programación.',
                ]);
            }

            $inicio = $inicioProgramado === null ? null : Date::parse($inicioProgramado);
            $entrega = $entregaAcordada === null ? null : Date::parse($entregaAcordada);
            $esCobertura = $trabajo->tipoServicio->codigo === CodigoTipoServicio::COBERTURA;
            if (! $iniciativa->admiteFechaEnPeriodo($esCobertura ? $inicio : $entrega)) {
                throw ValidationException::withMessages($esCobertura
                    ? ['fecha_inicio_programada' => 'El inicio previsto debe estar dentro del periodo de la solicitud o campaña.']
                    : ['fecha_entrega_acordada' => 'La entrega acordada debe estar dentro del periodo de la solicitud o campaña.']);
            }

            $prioridad = null;

            if ($prioridadId !== null) {
                $prioridad = Prioridad::query()->lockForUpdate()->find($prioridadId);

                if (
                    $prioridad === null
                    || (! $prioridad->activo && $prioridadId !== $trabajo->prioridad_operativa_id)
                ) {
                    throw ValidationException::withMessages([
                        'prioridad_operativa_id' => 'Selecciona una prioridad operativa activa.',
                    ]);
                }
            }

            $campos = [
                'prioridad_operativa_id',
                'fecha_inicio_programada',
                'fecha_entrega_acordada',
                'indicaciones_internas',
            ];

            $antes = Arr::only($trabajo->getAttributes(), $campos);
            $fechaAnterior = $trabajo->fechaLimite()->toDateTimeString();

            $trabajo->prioridadOperativa()->associate($prioridad);
            $trabajo->fecha_inicio_programada = $inicio;
            $trabajo->fecha_entrega_acordada = $entrega;
            $trabajo->indicaciones_internas = $indicacionesInternas;

            $cambios = Arr::only($trabajo->getDirty(), $campos);

            if ($cambios === []) {
                return;
            }

            if (! $trabajo->save()) {
                throw new RuntimeException('No se pudo guardar la programación del trabajo.');
            }

            $this->historial->registrarTrabajo(
                trabajo: $trabajo,
                usuario: $actorActual,
                accion: 'trabajo_programacion_actualizada',
                descripcion: 'Se actualizó la programación del trabajo.',
                valoresAnteriores: Arr::only($antes, array_keys($cambios)),
                valoresNuevos: $cambios
            );

            $this->avisos->notificarReprogramacion($trabajo, $iniciativa, $fechaAnterior);
        });
    }
}
