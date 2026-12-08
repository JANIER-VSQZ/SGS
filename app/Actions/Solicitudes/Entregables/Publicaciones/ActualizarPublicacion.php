<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Entregables\Publicaciones;

use App\Actions\Solicitudes\Entregables\OperacionEntregable;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ActualizarPublicacion
{
    public function __construct(
        private readonly OperacionEntregable $operacion,
        private readonly OperacionPublicacion $publicaciones,
    ) {}

    /** @param array<string, mixed> $datos Datos validados por UpdatePublicacionRequest. */
    public function execute(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        int $publicacionId,
        User $actor,
        array $datos,
        int $version,
    ): void {
        DB::transaction(function () use ($trabajo, $entregable, $publicacionId, $actor, $datos, $version): void {
            [$actor, $iniciativa, $trabajo] = $this->operacion->bloquearTrabajo($trabajo, $actor);
            $entregable = $this->operacion->bloquearEntregable($trabajo, $entregable, $actor, 'gestionarPublicaciones');
            $this->operacion->validarVersion($iniciativa, $version);
            $this->publicaciones->validarDestino($entregable);
            $publicacion = $this->publicaciones->bloquearModificable($entregable, $publicacionId);

            $antes = $this->publicaciones->datosHistorial($publicacion);
            $this->publicaciones->planificar($publicacion, $datos);
            $campos = array_keys($publicacion->getDirty());

            if ($campos === []) {
                return;
            }

            $this->operacion->guardar($publicacion);
            $this->operacion->registrarEvento(
                $trabajo,
                $actor,
                $entregable,
                'publicacion_actualizada',
                'Se actualizó la planificación de una publicación.',
                $antes,
                [...$this->publicaciones->datosHistorial($publicacion), 'campos_modificados' => $campos],
            );
        });
    }
}
