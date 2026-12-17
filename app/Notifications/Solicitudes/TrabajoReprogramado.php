<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Notifications\Messages\MailMessage;

class TrabajoReprogramado extends NotificacionTrabajo
{
    public function __construct(
        TrabajoComunicacional $trabajo,
        IniciativaComunicacional $iniciativa,
        private readonly string $fechaAnterior,
    ) {
        parent::__construct($trabajo, $iniciativa);
    }

    protected function sigueVigente(TrabajoComunicacional $trabajo): bool
    {
        return $trabajo->estaAceptado()
            && in_array($trabajo->estado_ejecucion, CodigoEstadoEjecucion::CODIGOS_PENDIENTES, true)
            && $trabajo->fechaLimite()->toDateTimeString() === $this->fechaLimite;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->conEnlace($this->mensaje('Cambió la fecha límite de un trabajo', 'Reprogramado')
            ->line('Fecha límite anterior: '.$this->formatearFecha($this->fechaAnterior))
            ->line('Nueva fecha límite: '.$this->formatearFecha($this->fechaLimite)));
    }
}
