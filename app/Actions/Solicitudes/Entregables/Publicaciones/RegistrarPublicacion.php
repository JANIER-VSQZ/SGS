<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Entregables\Publicaciones;

use App\Actions\Solicitudes\Entregables\OperacionEntregable;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrarPublicacion
{
    public function __construct(
        private readonly OperacionEntregable $operacion,
        private readonly OperacionPublicacion $publicaciones,
    ) {}

    /** @param array<string, mixed> $datos Datos validados por StorePublicacionRequest. */
    public function execute(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        User $actor,
        array $datos,
        int $version,
    ): Publicacion {
        return DB::transaction(function () use ($trabajo, $entregable, $actor, $datos, $version): Publicacion {
            [$actor, $iniciativa, $trabajo] = $this->operacion->bloquearTrabajo($trabajo, $actor);
            $entregable = $this->operacion->bloquearEntregable($trabajo, $entregable, $actor, 'gestionarPublicaciones');

            $envio = strtolower($datos['envio']);
            $existente = $entregable->publicaciones()
                ->where('responsable_id', $actor->id)->where('envio', $envio)->first();

            if ($existente !== null) {
                return $existente;
            }

            $this->operacion->validarVersion($iniciativa, $version);
            $this->publicaciones->validarDestino($entregable);

            $publicacion = $entregable->publicaciones()->make();
            $publicacion->responsable()->associate($actor);
            $publicacion->envio = $envio;
            $this->publicaciones->planificar($publicacion, $datos);
            $this->operacion->guardar($publicacion);

            $programada = $publicacion->estado === EstadoPublicacion::PROGRAMADA;

            $this->operacion->registrarEvento(
                $trabajo,
                $actor,
                $entregable,
                $programada ? 'publicacion_programada' : 'publicacion_registrada',
                $programada ? 'Se programó una publicación.' : 'Se registró una publicación pendiente.',
                despues: $this->publicaciones->datosHistorial($publicacion),
            );

            return $publicacion;
        });
    }
}
