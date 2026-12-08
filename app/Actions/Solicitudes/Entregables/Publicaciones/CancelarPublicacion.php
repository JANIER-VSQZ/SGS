<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Entregables\Publicaciones;

use App\Actions\Solicitudes\Entregables\OperacionEntregable;
use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelarPublicacion
{
    public function __construct(
        private readonly OperacionEntregable $operacion,
        private readonly OperacionPublicacion $publicaciones,
    ) {}

    public function execute(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        int $publicacionId,
        User $actor,
        string $motivo,
        int $version,
    ): void {
        DB::transaction(function () use ($trabajo, $entregable, $publicacionId, $actor, $motivo, $version): void {
            [$actor, $iniciativa, $trabajo] = $this->operacion->bloquearTrabajo($trabajo, $actor);
            $entregable = $this->operacion->bloquearEntregable($trabajo, $entregable, $actor, 'gestionarPublicaciones');
            $this->operacion->validarVersion($iniciativa, $version);
            $this->publicaciones->validarDestino($entregable);
            $publicacion = $this->publicaciones->bloquearModificable($entregable, $publicacionId);

            $motivo = trim($motivo);
            if ($motivo === '') {
                throw ValidationException::withMessages(['motivo' => 'Indica el motivo de cancelación.']);
            }

            $antes = $this->publicaciones->datosHistorial($publicacion);
            $publicacion->estado = EstadoPublicacion::CANCELADA;
            $this->operacion->guardar($publicacion);

            $this->operacion->registrarEvento(
                $trabajo,
                $actor,
                $entregable,
                'publicacion_cancelada',
                'Se canceló una publicación.',
                $antes,
                [...$this->publicaciones->datosHistorial($publicacion), 'motivo' => $motivo],
            );
        });
    }
}
