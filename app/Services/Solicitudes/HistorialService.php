<?php

namespace App\Services\Solicitudes;

use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use InvalidArgumentException;
use RuntimeException;

class HistorialService
{
    /**
     * @param  array<string, mixed>|null  $valoresAnteriores
     * @param  array<string, mixed>|null  $valoresNuevos
     */
    public function registrarIniciativa(
        IniciativaComunicacional $iniciativa,
        User $usuario,
        string $accion,
        string $descripcion,
        ?array $valoresAnteriores = null,
        ?array $valoresNuevos = null,
    ): HistorialIniciativa {
        $historial = $iniciativa->historial()->make();
        $historial->usuario()->associate($usuario);
        $historial->accion = $accion;
        $historial->descripcion = $descripcion;
        $historial->valores_anteriores = $valoresAnteriores;
        $historial->valores_nuevos = $valoresNuevos;

        if (! $historial->save()) {
            throw new RuntimeException('No se pudo guardar el historial de la iniciativa.');
        }

        return $historial;
    }

    /**
     * @param  array<string, mixed>|null  $valoresAnteriores
     * @param  array<string, mixed>|null  $valoresNuevos
     */
    public function registrarTrabajo(
        TrabajoComunicacional $trabajo,
        User $usuario,
        string $accion,
        string $descripcion,
        ?array $valoresAnteriores = null,
        ?array $valoresNuevos = null,
        ?EntregableTrabajo $entregable = null,
    ): HistorialIniciativa {
        if ($entregable !== null && (! $entregable->exists || ! $trabajo->exists
            || ! $trabajo->entregables()->withTrashed()->whereKey($entregable->getKey())->exists())) {
            throw new InvalidArgumentException('El entregable registrado debe pertenecer al trabajo del historial.');
        }

        $historial = $trabajo->historial()->make();

        $historial->iniciativa_id = $trabajo->iniciativa_id;
        $historial->usuario()->associate($usuario);

        if ($entregable !== null) {
            $historial->entregable()->associate($entregable);
        }

        $historial->accion = $accion;
        $historial->valores_anteriores = $valoresAnteriores;
        $historial->valores_nuevos = $valoresNuevos;
        $historial->descripcion = $descripcion;

        if (! $historial->save()) {
            throw new RuntimeException('No se pudo guardar el historial del trabajo.');
        }

        return $historial;
    }
}
