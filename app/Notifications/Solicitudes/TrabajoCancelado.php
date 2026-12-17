<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Illuminate\Notifications\Messages\MailMessage;

class TrabajoCancelado extends NotificacionTrabajo
{
    private readonly string $motivo;

    public function __construct(
        TrabajoComunicacional $trabajo,
        IniciativaComunicacional $iniciativa,
        bool $paraSolicitante = false,
    ) {
        parent::__construct($trabajo, $iniciativa, $paraSolicitante);

        $this->motivo = $trabajo->motivo_cancelacion ?? '';
    }

    protected function sigueVigente(TrabajoComunicacional $trabajo): bool
    {
        return $trabajo->estado_ejecucion === CodigoEstadoEjecucion::CANCELADO;
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->conEnlace($this->mensaje('Se canceló un trabajo', 'Cancelado')
            ->lineIf($this->motivo !== '', 'Motivo: '.$this->motivo));
    }
}
