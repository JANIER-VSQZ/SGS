<?php

namespace App\Actions\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Services\Solicitudes\HistorialService;
use DomainException;
use RuntimeException;

class IniciarRevisionTrabajo
{
    public function __construct(private HistorialService $historialService) {}

    public function execute(TrabajoComunicacional $trabajo, User $usuario): TrabajoComunicacional
    {
        return $trabajo->getConnection()->transaction(function () use ($trabajo, $usuario): TrabajoComunicacional {
            IniciativaComunicacional::query()->lockForUpdate()->findOrFail($trabajo->iniciativa_id);

            $trabajo = $trabajo->newQuery()
                ->lockForUpdate()
                ->findOrFail($trabajo->id);

            if ($trabajo->estado_aprobacion !== CodigoEstadoAprobacion::PENDIENTE) {
                throw new DomainException('El trabajo no se encuentra en estado pendiente.');
            }

            if ($trabajo->estado_ejecucion !== CodigoEstadoEjecucion::SIN_INICIAR) {
                throw new DomainException('El trabajo ya no se encuentra sin iniciar.');
            }

            $estadoAnterior = $trabajo->estado_aprobacion;
            $trabajo->estado_aprobacion = CodigoEstadoAprobacion::EN_REVISION;

            if (! $trabajo->save()) {
                throw new RuntimeException('No se pudo guardar el estado de revisión del trabajo.');
            }

            $this->historialService->registrarTrabajo(
                trabajo: $trabajo,
                usuario: $usuario,
                accion: 'revision_iniciada',
                descripcion: 'Se inició la revisión del trabajo.',
                valoresAnteriores: ['estado_aprobacion' => $estadoAnterior->value],
                valoresNuevos: ['estado_aprobacion' => $trabajo->estado_aprobacion->value],
            );

            return $trabajo;
        });
    }
}
