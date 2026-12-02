<?php

namespace Database\Factories\Solicitudes\Iniciativas;

use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\PlanificacionComunicacional;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;
use InvalidArgumentException;

/** @extends Factory<PlanificacionComunicacional> */
class PlanificacionComunicacionalFactory extends Factory
{
    protected $model = PlanificacionComunicacional::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'iniciativa_id' => IniciativaComunicacional::factory()->dePlanificacion(),
            'efemerides_id' => null,
            'fecha_ocurrencia' => fn (array $atributos): CarbonInterface => isset($atributos['efemerides_id'])
                ? Date::parse(Efemeride::query()->whereKey($atributos['efemerides_id'])->firstOrFail()->fecha)->setTime(9, 0)
                : now()->addWeeks(2)->setTime(9, 0),
        ];
    }

    public function conEfemeride(?Efemeride $efemeride = null): static
    {
        return $this->for($efemeride ?? Efemeride::factory()->institucional(), 'efemeride');
    }

    public function sinEfemeride(): static
    {
        return $this->state(['efemerides_id' => null]);
    }

    public function configure(): static
    {
        return $this->afterMaking(function (PlanificacionComunicacional $planificacion): void {
            if (! $planificacion->iniciativa()->firstOrFail()->esPlanificacion()) {
                throw new InvalidArgumentException('La planificación requiere una iniciativa con origen planificación.');
            }
        });
    }
}
