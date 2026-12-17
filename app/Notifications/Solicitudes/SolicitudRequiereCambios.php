<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\User;
use App\Notifications\NotificacionCorreo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;

class SolicitudRequiereCambios extends NotificacionCorreo
{
    /** @param list<string> $observaciones */
    public function __construct(
        private readonly int $iniciativaId,
        private readonly int $revisionId,
        private readonly string $nombreActividad,
        private readonly array $observaciones,
        private readonly string $url,
    ) {
        parent::__construct();

    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || ! parent::shouldSend($notifiable, $channel)) {
            return false;
        }

        $iniciativa = IniciativaComunicacional::query()
            ->with('solicitud.ultimaRevision')
            ->find($this->iniciativaId);

        return $iniciativa !== null
            && $iniciativa->solicitud?->ultimaRevision?->id === $this->revisionId
            && Gate::forUser($notifiable)->allows('corregirSolicitud', $iniciativa);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tu solicitud requiere cambios')
            ->greeting('Comunicaciones solicitó cambios')
            ->line('Actividad: '.$this->nombreActividad)
            ->line('Observaciones de Comunicaciones: ')
            ->lines($this->observaciones)
            ->action('Corregir solicitud', $this->url)
            ->line('Atiende las observaciones y reenvía la solicitud para una nueva revisión.')
            ->salutation('Equipo de comunicaciones · ASONOG');
    }
}
