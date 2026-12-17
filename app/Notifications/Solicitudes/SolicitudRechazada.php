<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Notifications\NotificacionCorreo;
use Illuminate\Notifications\Messages\MailMessage;

class SolicitudRechazada extends NotificacionCorreo
{
    public function __construct(
        private readonly string $nombreActividad,
        private readonly string $motivo,
        private readonly string $url,
    ) {
        parent::__construct();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Solicitud Rechazada')
            ->line('El equipo de comunicaciones rechazó tu solicitud.')
            ->line('Actividad: '.$this->nombreActividad)
            ->line('Motivo del rechazo: '.$this->motivo)
            ->action('Consultar solicitud', $this->url)
            ->salutation('Equipo de comunicaciones · ASONOG');
    }
}
