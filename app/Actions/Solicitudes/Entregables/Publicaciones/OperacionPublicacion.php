<?php

declare(strict_types=1);

namespace App\Actions\Solicitudes\Entregables\Publicaciones;

use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Date;
use Illuminate\Validation\ValidationException;

class OperacionPublicacion
{
    public function validarDestino(EntregableTrabajo $entregable): void
    {
        if (! $entregable->requierePublicacion()) {
            throw ValidationException::withMessages([
                'se_publica' => 'El entregable no requiere publicación.',
            ]);
        }
    }

    public function bloquearModificable(EntregableTrabajo $entregable, int $publicacionId): Publicacion
    {
        $publicacion = $entregable->publicaciones()->lockForUpdate()->findOrFail($publicacionId);

        if (! in_array($publicacion->estado, [
            EstadoPublicacion::PENDIENTE,
            EstadoPublicacion::PROGRAMADA,
        ], true)) {
            throw ValidationException::withMessages([
                'publicacion' => 'El estado actual de la publicación no admite esta operación.',
            ]);
        }

        return $publicacion;
    }

    /** @param array<string, mixed> $datos Datos validados por el Request de planificación. */
    public function planificar(Publicacion $publicacion, array $datos): void
    {
        $plataformaId = (int) $datos['plataforma_id'];
        $plataforma = Plataforma::query()->lockForUpdate()->find($plataformaId);

        if ($plataforma === null || (! $plataforma->activo && $plataformaId !== $publicacion->plataforma_id)) {
            throw ValidationException::withMessages([
                'plataforma_id' => 'Selecciona una plataforma activa.',
            ]);
        }

        $fecha = $datos['fecha_programada'] ?? null;
        $fechaAnterior = $publicacion->fecha_programada;
        $programada = $fechaAnterior;

        if ($fecha !== $fechaAnterior?->format('Y-m-d\TH:i')) {
            $programada = $fecha === null ? null : Date::parse($fecha, config('app.timezone'));

            if ($programada !== null && ! $programada->isAfter(now())) {
                throw ValidationException::withMessages([
                    'fecha_programada' => 'Selecciona una fecha programada futura.',
                ]);
            }
        }

        $publicacion->fill(Arr::only($datos, ['texto_publicacion', 'observaciones']));
        $publicacion->plataforma()->associate($plataforma);
        $publicacion->fecha_programada = $programada;
        $publicacion->estado = $programada === null ? EstadoPublicacion::PENDIENTE : EstadoPublicacion::PROGRAMADA;
    }

    /** @return array<string, mixed> */
    public function datosHistorial(Publicacion $publicacion): array
    {
        return [
            'publicacion_id' => $publicacion->id,
            ...Arr::only($publicacion->getAttributes(), [
                'plataforma_id', 'estado', 'fecha_programada', 'fecha_publicacion', 'publicado_por',
            ]),
        ];
    }
}
