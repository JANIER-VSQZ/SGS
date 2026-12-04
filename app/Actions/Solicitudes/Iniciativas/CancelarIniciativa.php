<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion as Aprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion as Ejecucion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use App\Policies\Solicitudes\IniciativaPolicy;
use App\Services\Solicitudes\HistorialService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class CancelarIniciativa
{
    public function __construct(private IniciativaPolicy $policy, private HistorialService $historial) {}

    public function execute(IniciativaComunicacional $iniciativa, User $usuario, string $motivo): void
    {
        DB::transaction(function () use ($iniciativa, $usuario, $motivo): void {
            $iniciativa = IniciativaComunicacional::query()->lockForUpdate()->findOrFail($iniciativa->id);
            $iniciativa->setRelation('trabajos', $iniciativa->trabajos()->lockForUpdate()->get());
            Gate::authorize('cancelar', $iniciativa);
            $fecha = now();

            foreach ($iniciativa->trabajos as $trabajo) {
                if (! $this->policy->trabajoCancelable($usuario, $trabajo)) {
                    continue;
                }

                $anterior = [
                    'estado_aprobacion' => $trabajo->estado_aprobacion?->value,
                    'estado_ejecucion' => $trabajo->estado_ejecucion?->value,
                ];
                $trabajo->estado_ejecucion = Ejecucion::CANCELADO;
                if (in_array($trabajo->estado_aprobacion, [Aprobacion::PENDIENTE, Aprobacion::EN_REVISION, Aprobacion::REQUIERE_CAMBIOS], true)) {
                    $trabajo->estado_aprobacion = Aprobacion::RETIRADA;
                }
                $trabajo->cancelador()->associate($usuario);
                $trabajo->fecha_cancelacion = $fecha;
                $trabajo->motivo_cancelacion = $motivo;
                if (! $trabajo->save()) {
                    throw new RuntimeException('No se pudo cancelar el trabajo.');
                }

                $this->historial->registrarTrabajo($trabajo, $usuario, 'trabajo_cancelado', 'Se canceló el trabajo.', $anterior, [
                    'estado_aprobacion' => $trabajo->estado_aprobacion?->value,
                    'estado_ejecucion' => $trabajo->estado_ejecucion->value,
                    'motivo' => $motivo,
                ]);
            }

            $this->historial->registrarIniciativa($iniciativa, $usuario, 'iniciativa_cancelada', 'Se cancelaron los trabajos elegibles de la iniciativa.');
        });
    }
}
