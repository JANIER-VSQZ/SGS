<?php

declare(strict_types=1);

namespace App\Notifications\Solicitudes;

use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use App\Notifications\NotificacionCorreo;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;

abstract class NotificacionTrabajo extends NotificacionCorreo
{
    protected readonly int $trabajoId;

    protected readonly string $fechaLimite;

    private readonly string $actividad;

    private readonly string $titulo;

    protected readonly string $url;

    public function __construct(
        TrabajoComunicacional $trabajo,
        IniciativaComunicacional $iniciativa,
        private readonly bool $paraSolicitante = false,
    ) {
        parent::__construct();

        $this->trabajoId = $trabajo->id;
        $this->fechaLimite = $trabajo->fechaLimite()->toDateTimeString();
        $this->actividad = $iniciativa->nombre_actividad;
        $this->titulo = $trabajo->titulo;
        $this->url = $paraSolicitante
            ? route('solicitudes.show', ['codigo' => $iniciativa->codigo])
            : route('trabajos.show', ['trabajo' => $trabajo->codigo]);
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || ! parent::shouldSend($notifiable, $channel)) {
            return false;
        }

        $trabajo = TrabajoComunicacional::query()->find($this->trabajoId);

        if ($trabajo === null || ! $this->sigueVigente($trabajo)) {
            return false;
        }

        if ($this->paraSolicitante) {
            $iniciativa = $trabajo->iniciativa;
            $gate = Gate::forUser($notifiable);

            return $iniciativa !== null
                && $iniciativa->esSolicitud()
                && $iniciativa->solicitud?->solicitante_id === $notifiable->id
                && $gate->allows('solicitudes.ver_propias')
                && $gate->allows('view', $iniciativa);
        }

        return $this->puedeRecibirComoResponsable($trabajo, $notifiable);
    }

    protected function puedeRecibirComoResponsable(TrabajoComunicacional $trabajo, User $usuario): bool
    {
        return $trabajo->asignaciones()->activas()->deUsuario($usuario->id)->exists()
            && Gate::forUser($usuario)->allows('view', $trabajo);
    }

    abstract protected function sigueVigente(TrabajoComunicacional $trabajo): bool;

    protected function mensaje(string $asunto, string $estado): MailMessage
    {
        return (new MailMessage)
            ->subject($asunto.' | SGS ASONOG')
            ->greeting($asunto)
            ->line('Actividad: '.$this->actividad)
            ->line('Trabajo: '.$this->titulo)
            ->line('Estado: '.$estado)
            ->salutation('Equipo de Comunicaciones · ASONOG');
    }

    protected function conEnlace(MailMessage $mensaje): MailMessage
    {
        return $mensaje->action(
            $this->paraSolicitante ? 'Consultar solicitud' : 'Consultar trabajo',
            $this->url,
        );
    }

    protected function formatearFecha(string $fecha): string
    {
        return Date::parse($fecha)->format('d/m/Y H:i').' (hora de Honduras)';
    }
}
