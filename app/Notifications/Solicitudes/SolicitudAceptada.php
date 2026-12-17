<?php

namespace App\Notifications\Solicitudes;

use App\Notifications\NotificacionCorreo;
use Illuminate\Notifications\Messages\MailMessage;

class SolicitudAceptada extends NotificacionCorreo
{
    /**
     * Create a new notification instance.
     */
    public function __construct(
        private readonly string $nombreActividad,
        private readonly string $url,
    ) {
        parent::__construct();
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Solicitud Aceptada')
            ->greeting('Tu solicitud ha sido aceptada')
            ->line(
                'El equipo de Comunicaciones ha aceptado tu solicitud'
            )
            ->line('Actividad: '.$this->nombreActividad)
            ->action('consultar solicitud', $this->url)
            ->salutation('Equipo de Comunicaciones - ASONOG');
    }
}
