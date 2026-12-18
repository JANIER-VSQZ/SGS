<?php

declare(strict_types=1);

namespace App\Notifications\Organigrama;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Empleado;
use App\Notifications\NotificacionCorreo;
use App\Services\Organigrama\CumpleanosService;
use Carbon\CarbonImmutable;
use Illuminate\Notifications\Messages\MailMessage;

class CumpleanosEmpleados extends NotificacionCorreo
{
    /** @param list<string> $nombres */
    public function __construct(
        private readonly string $fecha,
        private readonly array $nombres,
    ) {
        parent::__construct();
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $channel === 'mail'
            && $notifiable instanceof Empleado
            && $notifiable->estado === EstadoRegistro::Activo
            && today()->toDateString() === $this->fecha
            && $notifiable->routeNotificationForMail() !== null;
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $mensaje = (new MailMessage)
            ->greeting($notifiable instanceof Empleado ? 'Hola, '.$notifiable->nombre_completo : 'Hola')
            ->salutation('ASONOG');

        if ($notifiable instanceof Empleado
            && app(CumpleanosService::class)->esCumpleanosEn($notifiable, CarbonImmutable::parse($this->fecha))) {
            return $mensaje
                ->subject('¡Feliz cumpleaños! | SGS ASONOG')
                ->line('Hoy es tu cumpleaños y en ASONOG queremos felicitarte.')
                ->line('Te deseamos un día lleno de alegría. ¡Disfruta tu celebración!');
        }

        return $mensaje
            ->subject('Cumpleaños de hoy | SGS ASONOG')
            ->line('Hoy celebramos el cumpleaños de:')
            ->lines($this->nombres)
            ->line('Les deseamos un feliz cumpleaños.');
    }
}
