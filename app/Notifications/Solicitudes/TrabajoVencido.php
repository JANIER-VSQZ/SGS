<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\NotificacionCorreo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;

class TrabajoVencido extends NotificacionCorreo
{
    public function __construct(
        private readonly int $trabajoId,
        private readonly string $nombreActividad,
        private readonly string $tituloTrabajo,
        private readonly string $fechaLimite,
        private readonly string $url,
    ) {
        parent::__construct();
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || ! parent::shouldSend($notifiable, $channel)) {
            return false;
        }

        $trabajo = TrabajoComunicacional::query()
            ->asignadosA($notifiable->id)
            ->find($this->trabajoId);

        return $trabajo !== null
            && $trabajo->estaVencido()
            && $trabajo->fechaLimite()->toDateTimeString() === $this->fechaLimite
            && Gate::forUser($notifiable)->allows('view', $trabajo);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $fecha = Date::parse($this->fechaLimite)->format('d/m/Y H:i');

        return (new MailMessage)
            ->subject('Trabajo vencido | SGS ASONOG')
            ->greeting('Venció el plazo de un trabajo asignado')
            ->line('Actividad: '.$this->nombreActividad)
            ->line('Trabajo: '.$this->tituloTrabajo)
            ->line('Fecha límite: '.$fecha.' (hora de Honduras)')
            ->action('Consultar trabajo', $this->url)
            ->salutation('Equipo de Comunicaciones · ASONOG');
    }
}
