<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use App\Notifications\NotificacionCorreo;
use Illuminate\Support\Facades\Gate;

abstract class NotificacionRevisionSolicitud extends NotificacionCorreo
{
    protected function revisorPuedeConsultar(object $notifiable, string $channel, int $iniciativaId): bool
    {
        if (! $notifiable instanceof User || ! parent::shouldSend($notifiable, $channel)) {
            return false;
        }

        $iniciativa = IniciativaComunicacional::query()
            ->with('solicitud')
            ->find($iniciativaId);

        return $iniciativa !== null
            && Gate::forUser($notifiable)->allows('revisarSolicitud', $iniciativa);
    }
}
