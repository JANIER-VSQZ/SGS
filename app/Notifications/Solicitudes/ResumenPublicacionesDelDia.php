<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Models\User;
use App\Notifications\NotificacionCorreo;
use App\Services\Solicitudes\Entregables\PublicacionesProgramadasDelDia;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;

/** @phpstan-import-type TrabajoDelDia from PublicacionesProgramadasDelDia */
class ResumenPublicacionesDelDia extends NotificacionCorreo
{
    /** @var list<TrabajoDelDia>|null */
    private ?array $trabajos = null;

    public function __construct(private readonly string $fecha)
    {
        parent::__construct();
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $notifiable instanceof User
            && parent::shouldSend($notifiable, $channel)
            && $this->fecha === today()->toDateString()
            && $this->resumen($notifiable) !== [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mensaje = (new MailMessage)
            ->subject('Publicaciones programadas para hoy | SGS ASONOG')
            ->greeting($notifiable instanceof User ? 'Hola, '.$notifiable->name : 'Hola')
            ->line('Estas son las publicaciones programadas para tus trabajos el '.Date::parse($this->fecha)->format('d/m/Y').'. Las horas corresponden a Honduras.');

        $trabajos = $notifiable instanceof User ? $this->resumen($notifiable) : [];

        foreach ($trabajos as $trabajo) {
            $mensaje->line('Trabajo: '.$trabajo['titulo']);

            foreach ($trabajo['publicaciones'] as $publicacion) {
                $mensaje->line($publicacion['hora'].' · '.$publicacion['entregable'].' · '.$publicacion['plataforma']);
            }
        }

        return $mensaje->action('Consultar trabajos', route('trabajos.index'))
            ->salutation('Equipo de Comunicaciones · ASONOG');
    }

    /** @return list<TrabajoDelDia> */
    private function resumen(User $usuario): array
    {
        return $this->trabajos ??= app(PublicacionesProgramadasDelDia::class)
            ->resumen($usuario, Date::parse($this->fecha));
    }
}
