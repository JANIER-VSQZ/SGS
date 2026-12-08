<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Entregables;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class EliminarEntregable
{
    public function __construct(private readonly OperacionEntregable $operacion) {}

    public function execute(
        TrabajoComunicacional $trabajo,
        EntregableTrabajo $entregable,
        User $actor,
        int $version,
    ): void {
        DB::transaction(function () use ($trabajo, $entregable, $actor, $version): void {
            [$actor, $iniciativa, $trabajo] = $this->operacion->bloquearTrabajo($trabajo, $actor);
            $entregable = $this->operacion->bloquearEntregable($trabajo, $entregable, $actor, 'delete');
            $this->operacion->validarVersion($iniciativa, $version);

            if ($this->operacion->tieneDatosImpresion($entregable)
                || $this->operacion->tieneDatosEntrega($entregable)
                || $this->operacion->tienePublicacionesSinCancelar($entregable)) {
                throw ValidationException::withMessages([
                    'entregable' => 'El entregable tiene operaciones o publicaciones que deben conservarse.',
                ]);
            }

            $bajas = array_values(array_map('intval', $entregable->asociacionesArchivos()->pluck('id')->all()));
            $this->operacion->retirarAdjuntos($entregable, $bajas);

            if (! $entregable->delete()) {
                throw new RuntimeException('No se pudo eliminar el entregable.');
            }

            $this->operacion->registrarEvento(
                $trabajo,
                $actor,
                $entregable,
                'entregable_eliminado',
                'Se eliminó un entregable.',
                despues: ['adjuntos_retirados' => $bajas],
            );
        });
    }
}
