<?php

namespace Database\Factories\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Models\Solicitudes\Iniciativas\HistorialIniciativa;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\AsignacionTrabajo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Database\Factories\Solicitudes\Concerns\ContextoDeIniciativa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;

/** @extends Factory<HistorialIniciativa> */
class HistorialIniciativaFactory extends Factory
{
    use ContextoDeIniciativa;

    protected $model = HistorialIniciativa::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            ...$this->contextoDeIniciativa(),
            ...$this->accion('iniciativa_registrada', 'Se registró la iniciativa de prueba.'),
        ];
    }

    public function envioSolicitud(Solicitud $solicitud): static
    {
        return $this->general()->state([
            'iniciativa_id' => $solicitud->iniciativa_id,
            ...$this->accion('solicitud_enviada', 'La solicitud de prueba se envió a Comunicaciones.'),
        ]);
    }

    public function inicioRevision(TrabajoComunicacional $trabajo): static
    {
        return $this->deTrabajo($trabajo)->state($this->accion('revision_iniciada', 'Comunicaciones inició la revisión del trabajo.',
            ['estado_aprobacion' => CodigoEstadoAprobacion::PENDIENTE->value],
            ['estado_aprobacion' => CodigoEstadoAprobacion::EN_REVISION->value],
        ));
    }

    public function aprobacion(TrabajoComunicacional $trabajo): static
    {
        return $this->deTrabajo($trabajo)->state($this->accion('trabajo_aprobado', 'Se aprobó la cobertura de la actividad ficticia.',
            ['estado_aprobacion' => CodigoEstadoAprobacion::EN_REVISION->value],
            ['estado_aprobacion' => CodigoEstadoAprobacion::ACEPTADA->value],
        ));
    }

    public function rechazo(TrabajoComunicacional $trabajo): static
    {
        return $this->deTrabajo($trabajo)->state($this->accion('trabajo_rechazado', 'La actividad coincide con un compromiso previo.',
            ['estado_aprobacion' => CodigoEstadoAprobacion::EN_REVISION->value],
            ['estado_aprobacion' => CodigoEstadoAprobacion::RECHAZADA->value],
        ));
    }

    public function cambioPrioridad(TrabajoComunicacional $trabajo): static
    {
        return $this->deTrabajo($trabajo)->state($this->accion('prioridad_cambiada', 'Se adelantó el material para la convocatoria.',
            ['prioridad' => 'normal'],
            ['prioridad' => 'alta'],
        ));
    }

    public function asignacion(AsignacionTrabajo $asignacion): static
    {
        return $this->deTrabajo($asignacion->trabajo()->firstOrFail())->state($this->accion(
            'responsable_asignado',
            'Se asignó una persona al trabajo de Comunicaciones.',
            null,
            ['usuario_id' => (int) $asignacion->usuario_id],
        ));
    }

    public function cambioFechaEntrega(TrabajoComunicacional $trabajo): static
    {
        $fecha = Date::parse($trabajo->fecha_entrega_acordada ?? $trabajo->fecha_entrega_solicitada)->toImmutable();

        return $this->deTrabajo($trabajo)->state($this->accion('entrega_reprogramada', 'Se reprogramó la entrega del material.',
            ['fecha_entrega_acordada' => $fecha->toDateTimeString()],
            ['fecha_entrega_acordada' => $fecha->addDays(3)->toDateTimeString()],
        ));
    }

    public function finalizacion(TrabajoComunicacional $trabajo): static
    {
        return $this->deTrabajo($trabajo)->state($this->accion('trabajo_finalizado', 'Se completó el trabajo de Comunicaciones.',
            ['estado_ejecucion' => CodigoEstadoEjecucion::EN_CURSO->value],
            ['estado_ejecucion' => CodigoEstadoEjecucion::TERMINADO->value],
        ));
    }

    public function cancelacion(TrabajoComunicacional $trabajo): static
    {
        return $this->deTrabajo($trabajo)->state($this->accion('trabajo_cancelado', 'Se canceló el trabajo al reprogramarse la actividad.',
            ['estado_ejecucion' => CodigoEstadoEjecucion::EN_CURSO->value],
            ['estado_ejecucion' => CodigoEstadoEjecucion::CANCELADO->value],
        ));
    }

    /**
     * @param  array<string, int|string>|null  $anteriores
     * @param  array<string, int|string>|null  $nuevos
     * @return array{accion: string, descripcion: string, valores_anteriores: array<string, int|string>|null, valores_nuevos: array<string, int|string>|null}
     */
    private function accion(string $accion, string $descripcion, ?array $anteriores = null, ?array $nuevos = null): array
    {
        return [
            'accion' => $accion,
            'descripcion' => $descripcion,
            'valores_anteriores' => $anteriores,
            'valores_nuevos' => $nuevos,
        ];
    }
}
