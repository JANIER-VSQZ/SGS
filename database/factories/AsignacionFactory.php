<?php

namespace Database\Factories;

use App\Models\Organigrama\Asignacion;
use App\Models\Organigrama\Empleado;
use App\Models\Organigrama\Puesto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Asignacion> */
class AsignacionFactory extends Factory
{
    protected $model = Asignacion::class;

    public function definition(): array
    {
        return [
            'empleado_id' => Empleado::factory(),
            'puesto_id' => Puesto::factory(),
            'fecha_inicio' => today()->subMonth()->toDateString(),
            'fecha_fin' => null,
            'es_principal' => false,
        ];
    }

    public function principal(): static
    {
        return $this->state(fn () => ['es_principal' => true]);
    }

    public function finalizada(): static
    {
        return $this->state(fn () => [
            'fecha_inicio' => today()->subYear()->toDateString(),
            'fecha_fin' => today()->subMonths(2)->toDateString(),
        ]);
    }
}
