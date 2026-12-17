<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use Illuminate\Notifications\Messages\MailMessage;

class SolicitudCorregida extends NotificacionRevisionSolicitud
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
            ->subject('Solicitud corregida y reenviada | SGS ASONOG')
            ->line('El solicitante atendió las observaciones y reenvió su solicitud para revisión.')
            ->line('Actividad: '.$this->nombreActividad)
            ->action('Revisar solicitud', $this->url)
            ->salutation('Equipo de Comunicaciones · ASONOG');
    }
}
