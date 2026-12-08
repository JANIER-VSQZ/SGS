<?php

namespace App\Actions\Solicitudes\Entregables;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\Iniciativas\AlmacenamientoAdjuntos;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegistrarEntregable
{
    public function __construct(
        private readonly OperacionEntregable $operacion,
        private readonly AlmacenamientoAdjuntos $archivos,
    ) {
    }

    /** @param array<string, mixed> $datos Datos validados por StoreEntregableRequest. */
    public function execute(
        TrabajoComunicacional $trabajo,
        User $actor,
        array $datos,
        int $version,
    ): EntregableTrabajo {
        return DB::transaction(function () use ($trabajo, $actor, $datos, $version): EntregableTrabajo {
            [$actor, $iniciativa, $trabajo] = $this->operacion->bloquearTrabajo($trabajo, $actor);

            Gate::forUser($actor)->authorize('create', [EntregableTrabajo::class, $trabajo]);

            $envio = strtolower($datos['envio']);
            $existente = $trabajo->entregables()->withTrashed()
                ->where('creado_por', $actor->id)->where('envio', $envio)->first();

            if ($existente !== null) {
                if ($existente->trashed()) {
                    throw ValidationException::withMessages(['envio' => 'Inicia un formulario nuevo.']);
                }
                return $existente;
            }

            $this->operacion->validarVersion($iniciativa, $version);
            $campos= $this->operacion->camposEntregable($datos);
            $adjuntos = $datos['archivos'] ?? [];
            $this->operacion->validarAdjuntos($trabajo, null, $adjuntos);

            $entregable = $trabajo->entregables()->make($campos);
            $entregable->creador()->associate($actor);
            $entregable->envio = $envio;
            $this->operacion->guardar($entregable);

            $agregados = $this->archivos->adjuntarAEntregable($entregable, $actor, $adjuntos);

            $this->operacion->registrarEvento(
                $trabajo,
                $actor,
                $entregable,
                'entregable_registrado',
                'Se registró un entregable.',
                despues: [
                    ...arr::only($campos, ['nombre', 'se_publica', 'se_imprime', 'se_entrega']),
                    'adjuntos_agregados' => $agregados,
                ],
            );
            return $entregable;
        });


    }
}
