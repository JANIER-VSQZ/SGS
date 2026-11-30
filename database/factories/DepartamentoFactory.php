<?php

namespace Database\Factories;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Departamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Departamento> */
class DepartamentoFactory extends Factory
{
    protected $model = Departamento::class;

    public function definition(): array
    {
        return [
            'codigo' => fake()->unique()->bothify('DEP-####??'),
            'nombre' => 'Departamento de '.fake()->randomElement(['Administración', 'Planificación', 'Proyectos', 'Tecnología']),
            'descripcion' => null,
            'estado' => EstadoRegistro::Activo,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['estado' => EstadoRegistro::Inactivo]);
    }
}
