<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

class TrabajoDesasignado extends NotificacionTrabajo
{
    protected function sigueVigente(TrabajoComunicacional $trabajo): bool
    {
        return true;
    }

    protected function puedeRecibirComoResponsable(TrabajoComunicacional $trabajo, User $usuario): bool
    {
        $asignaciones = $trabajo->asignaciones()->deUsuario($usuario->id);

        return (clone $asignaciones)->finalizadas()->exists()
            && ! $asignaciones->activas()->exists();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->mensaje('Retiraron tu asignación de un trabajo', 'Desasignado');
    }
}
