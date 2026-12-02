<?php

namespace Database\Factories\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Enums\Solicitudes\CodigoEstadoEjecucion;
use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Catalogos\Prioridad;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use App\Models\User;
use Carbon\CarbonInterface;
use Database\Factories\Solicitudes\Concerns\ConsultaCatalogos;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;

use function Illuminate\Support\enum_value;

/** @extends Factory<TrabajoComunicacional> */
class TrabajoComunicacionalFactory extends Factory
{
    use ConsultaCatalogos;

    protected $model = TrabajoComunicacional::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'codigo' => 'TRA-'.Str::uuid(),
            'titulo' => fake()->randomElement([
                'Documentar el taller de adaptación climática', 'Difundir la feria comunitaria',
                'Preparar materiales sobre gestión del riesgo', 'Visibilizar iniciativas de inclusión social',
            ]),
            'tipo_servicio_id' => $this->tipoServicio(CodigoTipoServicio::COBERTURA),
            'prioridad_id' => $this->prioridad('normal'),
            'iniciativa_id' => fn () => IniciativaComunicacional::factory(),
            'estado_aprobacion' => CodigoEstadoAprobacion::PENDIENTE,
            'estado_ejecucion' => CodigoEstadoEjecucion::SIN_INICIAR,
            'fecha_entrega_solicitada' => now()->addWeek(),
            'fecha_entrega_acordada' => fn (array $atributos): ?CarbonInterface => enum_value($atributos['estado_aprobacion']) === CodigoEstadoAprobacion::ACEPTADA->value
                ? Date::parse($atributos['fecha_entrega_solicitada'])
                : null,
            'fecha_evaluacion' => fn (array $atributos): ?CarbonInterface => $this->esEvaluado($atributos)
                ? $this->fechaEvaluacion($atributos)
                : null,
            'evaluado_por' => fn (array $atributos) => $this->esEvaluado($atributos) ? User::factory() : null,
            'motivo_rechazo' => fn (array $atributos): ?string => enum_value($atributos['estado_aprobacion']) === CodigoEstadoAprobacion::RECHAZADA->value
                ? 'La actividad coincide con un compromiso previo del equipo de Comunicaciones.'
                : null,
            'fecha_inicio_real' => fn (array $atributos): ?CarbonInterface => in_array(enum_value($atributos['estado_ejecucion']), [
                CodigoEstadoEjecucion::EN_CURSO->value, CodigoEstadoEjecucion::EN_PAUSA->value, CodigoEstadoEjecucion::TERMINADO->value,
            ], true) ? Date::parse($atributos['fecha_evaluacion'])->max(now()->subDays(3)) : null,
            'fecha_finalizacion' => fn (array $atributos): ?CarbonInterface => enum_value($atributos['estado_ejecucion']) === CodigoEstadoEjecucion::TERMINADO->value
                ? Date::parse($atributos['fecha_inicio_real'])->max(now()->subDay())
                : null,
            'fecha_cancelacion' => fn (array $atributos): ?CarbonInterface => enum_value($atributos['estado_ejecucion']) === CodigoEstadoEjecucion::CANCELADO->value
                ? Date::parse($atributos['fecha_inicio_real'] ?? $atributos['fecha_evaluacion'])->max(now())
                : null,
            'cancelado_por' => fn (array $atributos) => $atributos['fecha_cancelacion'] !== null
                ? ($atributos['evaluado_por'] ?? User::factory())
                : null,
            'motivo_cancelacion' => fn (array $atributos): ?string => $atributos['fecha_cancelacion'] !== null
                ? 'La actividad comunitaria fue reprogramada por la organización anfitriona.'
                : null,
        ];
    }

    public function pendiente(): static
    {
        return $this->conAprobacion(CodigoEstadoAprobacion::PENDIENTE);
    }

    public function enRevision(): static
    {
        return $this->conAprobacion(CodigoEstadoAprobacion::EN_REVISION);
    }

    public function requiereCambios(): static
    {
        return $this->conAprobacion(CodigoEstadoAprobacion::REQUIERE_CAMBIOS);
    }

    public function aceptado(): static
    {
        return $this->conAprobacion(CodigoEstadoAprobacion::ACEPTADA);
    }

    public function rechazado(): static
    {
        return $this->conAprobacion(CodigoEstadoAprobacion::RECHAZADA);
    }

    public function retirado(): static
    {
        return $this->conAprobacion(CodigoEstadoAprobacion::RETIRADA);
    }

    public function sinIniciar(): static
    {
        return $this->state(['estado_ejecucion' => CodigoEstadoEjecucion::SIN_INICIAR]);
    }

    public function enCurso(): static
    {
        return $this->aceptado()->state(['estado_ejecucion' => CodigoEstadoEjecucion::EN_CURSO]);
    }

    public function enPausa(): static
    {
        return $this->aceptado()->state(['estado_ejecucion' => CodigoEstadoEjecucion::EN_PAUSA]);
    }

    public function terminado(): static
    {
        return $this->aceptado()->state(['estado_ejecucion' => CodigoEstadoEjecucion::TERMINADO]);
    }

    public function cancelado(): static
    {
        return $this->state(['estado_ejecucion' => CodigoEstadoEjecucion::CANCELADO]);
    }

    public function vencido(): static
    {
        return $this->aceptado()->state(['fecha_entrega_solicitada' => now()->subDay()]);
    }

    public function deCobertura(): static
    {
        return $this->state(['tipo_servicio_id' => $this->tipoServicio(CodigoTipoServicio::COBERTURA)]);
    }

    public function deVideo(): static
    {
        return $this->state(['tipo_servicio_id' => $this->tipoServicio(CodigoTipoServicio::VIDEO)]);
    }

    public function deProductoGrafico(): static
    {
        return $this->state(['tipo_servicio_id' => $this->tipoServicio(CodigoTipoServicio::PRODUCTO_GRAFICO)]);
    }

    public function prioridadBaja(): static
    {
        return $this->state(['prioridad_id' => $this->prioridad('baja')]);
    }

    public function prioridadNormal(): static
    {
        return $this->state(['prioridad_id' => $this->prioridad('normal')]);
    }

    public function prioridadAlta(): static
    {
        return $this->state(['prioridad_id' => $this->prioridad('alta')]);
    }

    public function prioridadUrgente(): static
    {
        return $this->state(['prioridad_id' => $this->prioridad('urgente')]);
    }

    private function conAprobacion(CodigoEstadoAprobacion $estado): static
    {
        return $this->state([
            'estado_aprobacion' => $estado,
            'estado_ejecucion' => CodigoEstadoEjecucion::SIN_INICIAR,
        ]);
    }

    /** @param array<string, mixed> $atributos */
    private function esEvaluado(array $atributos): bool
    {
        return in_array(enum_value($atributos['estado_aprobacion']), [
            CodigoEstadoAprobacion::ACEPTADA->value, CodigoEstadoAprobacion::RECHAZADA->value, CodigoEstadoAprobacion::REQUIERE_CAMBIOS->value,
        ], true);
    }

    /** @param array<string, mixed> $atributos */
    private function fechaEvaluacion(array $atributos): CarbonInterface
    {
        $envio = Solicitud::query()->where('iniciativa_id', $atributos['iniciativa_id'])->value('fecha_envio');

        return $envio === null ? now()->subWeek() : Date::parse($envio)->max(now()->subWeek());
    }

    /** @return \Closure(): int */
    private function tipoServicio(CodigoTipoServicio $codigo): \Closure
    {
        return fn (): int => $this->idCatalogo(TipoServicio::query()->where('codigo', $codigo), "el tipo de servicio {$codigo->value}");
    }

    /** @return \Closure(): int */
    private function prioridad(string $codigo): \Closure
    {
        return fn (): int => $this->idCatalogo(Prioridad::query()->where('codigo', $codigo), "la prioridad {$codigo}");
    }
}
