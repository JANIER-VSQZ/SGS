<?php

namespace Database\Factories;

use App\Enums\TipoRelacion;
use App\Models\Organigrama\Puesto;
use App\Models\Organigrama\RelacionJerarquica;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RelacionJerarquica> */
class RelacionJerarquicaFactory extends Factory
{
    protected $model = RelacionJerarquica::class;

    public function definition(): array
    {
        return [
            'puesto_superior_id' => Puesto::factory(),
            'puesto_subordinado_id' => Puesto::factory(),
            'tipo' => fake()->randomElement(TipoRelacion::cases()),
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
        ];
    }

    public function finalizada(): static
    {
        return $this->state(fn () => [
            'fecha_inicio' => today()->subYear()->toDateString(),
            'fecha_fin' => today()->subMonths(2)->toDateString(),
        ]);
    }
}
