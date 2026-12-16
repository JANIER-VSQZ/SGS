<?php

namespace App\Notifications\Solicitudes;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SolicitudAceptada extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        private readonly string $nombreActividad,
        private readonly string $url,
    ){
        $this->afterCommit();   
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function shouldSend(
        object $notificable,
        string $channel,
    ): bool {
        return $notificable instanceof User
            && $notificable->is_active;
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
                'El equipo de Comunicaciones ha aceptado '
                . 'tu solicitud'
            )
            ->line('Actividad: '. $this->nombreActividad)
            ->action('consultar solicitud', $this->url)
            ->salutation('Equipo de Comunicaciones - ASONOG');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
