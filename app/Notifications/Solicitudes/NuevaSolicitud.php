<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use Illuminate\Notifications\Messages\MailMessage;

class NuevaSolicitud extends NotificacionRevisionSolicitud
{
    public function __construct(
        private readonly int $iniciativaId,
        private readonly string $nombreActividad,
        private readonly string $url,
    ) {
        parent::__construct();
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->revisorPuedeConsultar($notifiable, $channel, $this->iniciativaId);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nueva solicitud de comunicaciones')
            ->line('Se registró una solicitud de comunicaciones.')
            ->line('Actividad: '.$this->nombreActividad)
            ->action('Revisar solicitud', $this->url)
            ->salutation('ASONOG');
    }
}
