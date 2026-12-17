<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Notifications\Messages\MailMessage;

class TrabajoFinalizado extends NotificacionTrabajo
{
    protected function sigueVigente(TrabajoComunicacional $trabajo): bool
    {
        return $trabajo->estaTerminado();
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->conEnlace($this->mensaje('Se finalizó un trabajo', 'Terminado'));
    }
}
