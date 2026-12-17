<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Notifications\Messages\MailMessage;

class TrabajoAsignado extends NotificacionTrabajo
{
    protected function sigueVigente(TrabajoComunicacional $trabajo): bool
    {
        return $trabajo->estaAceptado()
            && in_array($trabajo->estado_ejecucion, CodigoEstadoEjecucion::CODIGOS_PENDIENTES, true);
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->conEnlace($this->mensaje('Te asignaron un trabajo', 'Asignado')
            ->line('Fecha límite: '.$this->formatearFecha($this->fechaLimite)));
    }
}
