<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Notifications\Messages\MailMessage;

class TrabajoProximoAVencer extends NotificacionTrabajo
{
    protected function sigueVigente(TrabajoComunicacional $trabajo): bool
    {
        $ahora = now();
        $fecha = $trabajo->fechaLimite();

        return $trabajo->estaAceptado()
            && in_array($trabajo->estado_ejecucion, CodigoEstadoEjecucion::CODIGOS_PENDIENTES, true)
            && $fecha->toDateTimeString() === $this->fechaLimite
            && $fecha->gt($ahora)
            && $fecha->lte($ahora->copy()->addDay());
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->conEnlace($this->mensaje('Un trabajo vence en las próximas 24 horas', 'Próximo a vencer')
            ->line('Fecha límite: '.$this->formatearFecha($this->fechaLimite)));
    }
}
