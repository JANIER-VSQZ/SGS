<?php

namespace Database\Factories;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Cargo;
use App\Models\Organigrama\Departamento;
use App\Models\Organigrama\Puesto;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Puesto> */
class PuestoFactory extends Factory
{
    protected $model = Puesto::class;

    public function definition(): array
    {
        return [
            'codigo' => fake()->unique()->bothify('PTO-####??'),
            'cargo_id' => Cargo::factory(),
            'departamento_id' => Departamento::factory(),
            'estado' => EstadoRegistro::Activo,
            'descripcion' => null,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['estado' => EstadoRegistro::Inactivo]);
    }
}
