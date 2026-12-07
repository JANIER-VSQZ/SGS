<?php

namespace App\Actions\Solicitudes\Trabajos;

use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class RegistrarObservacionTrabajo
{
    public function execute(TrabajoComunicacional $trabajo, User $actor, string $comentario): void
    {
        DB::transaction(function () use ($trabajo, $actor, $comentario): void {
            $actorActual = User::query()->lockForUpdate()->findOrFail($actor->id);
            $iniciativa = IniciativaComunicacional::query()
                ->lockForUpdate()->findOrFail($trabajo->iniciativa_id);
            $trabajo = $iniciativa->trabajos()
                ->lockForUpdate()->findOrFail($trabajo->id);

            Gate::forUser($actorActual)->authorize('ejecutar', $trabajo);

            $observacion = $trabajo->comentarios()->make(['comentario' => $comentario]);
            $observacion->iniciativa()->associate($iniciativa);
            $observacion->usuario()->associate($actorActual);
            $observacion->es_interno = true;

            if (! $observacion->save()) {
                throw new RuntimeException('No se pudo guardar la observación.');
            }
        });
    }
}
