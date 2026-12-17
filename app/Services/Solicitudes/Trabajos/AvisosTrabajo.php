<?php

declare(strict_types=1);

namespace App\Services\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\Solicitudes\NotificacionTrabajo;
use App\Notifications\Solicitudes\TrabajoCancelado;
use App\Notifications\Solicitudes\TrabajoFinalizado;
use App\Notifications\Solicitudes\TrabajoReprogramado;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AvisosTrabajo
{
    /** @return list<int> */
    public function responsablesActivos(TrabajoComunicacional $trabajo): array
    {
        $trabajo->loadMissing(['asignaciones' => fn (HasMany $asignaciones) => $asignaciones->activas()]);

        return array_values($trabajo->asignaciones
            ->filter(fn (AsignacionTrabajo $asignacion): bool => $asignacion->esAsignacionActiva())
            ->map(fn (AsignacionTrabajo $asignacion): int => $asignacion->usuario_id)
            ->all());
    }

    /** @param list<int> $destinatarios */
    public function enviar(array $destinatarios, NotificacionTrabajo $aviso): void
    {
        if ($destinatarios === []) {
            return;
        }

        DB::afterCommit(static function () use ($destinatarios, $aviso): void {
            try {
                $usuarios = User::query()->whereKey($destinatarios)->where('is_active', true)->get();

                Notification::send($usuarios, $aviso);
            } catch (Throwable $error) {
                report($error);
            }
        });
    }

    public function notificarReprogramacion(
        TrabajoComunicacional $trabajo,
        IniciativaComunicacional $iniciativa,
        string $fechaAnterior,
    ): void {
        if (! $trabajo->estaAceptado() || $fechaAnterior === $trabajo->fechaLimite()->toDateTimeString()) {
            return;
        }

        $this->enviar(
            $this->responsablesActivos($trabajo),
            new TrabajoReprogramado($trabajo, $iniciativa, $fechaAnterior),
        );
    }

    public function notificarCierre(TrabajoComunicacional $trabajo, IniciativaComunicacional $iniciativa): void
    {
        $clase = match ($trabajo->estado_ejecucion) {
            CodigoEstadoEjecucion::TERMINADO => TrabajoFinalizado::class,
            CodigoEstadoEjecucion::CANCELADO => TrabajoCancelado::class,
            default => null,
        };

        if ($clase === null) {
            return;
        }

        $solicitanteId = $iniciativa->esSolicitud() ? $iniciativa->solicitud?->solicitante_id : null;
        $responsables = $this->responsablesActivos($trabajo);

        if ($solicitanteId !== null) {
            $responsables = array_values(array_diff($responsables, [$solicitanteId]));
            $this->enviar([$solicitanteId], new $clase($trabajo, $iniciativa, paraSolicitante: true));
        }

        $this->enviar($responsables, new $clase($trabajo, $iniciativa));
    }
}
