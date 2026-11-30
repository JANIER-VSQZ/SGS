<?php

namespace Database\Factories;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Cargo;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cargo> */
class CargoFactory extends Factory
{
    protected $model = Cargo::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->randomElement(['Director', 'Coordinador', 'Técnico', 'Administrador']),
            'descripcion' => null,
            'estado' => EstadoRegistro::Activo,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['estado' => EstadoRegistro::Inactivo]);
    }
}
