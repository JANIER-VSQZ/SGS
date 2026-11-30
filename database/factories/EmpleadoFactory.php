<?php

namespace Database\Factories;

use App\Enums\EstadoRegistro;
use App\Models\Organigrama\Empleado;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Empleado> */
class EmpleadoFactory extends Factory
{
    protected $model = Empleado::class;

    public function definition(): array
    {
        return [
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'fecha_nacimiento' => fake()->dateTimeBetween('-65 years', '-18 years')->format('Y-m-d'),
            'fotografia' => null,
            'estado' => EstadoRegistro::Activo,
            'observaciones' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Empleado $empleado): void {
            if (fake()->boolean(70)) {
                $empleado->correos()->create([
                    'correo' => fake()->unique()->safeEmail(),
                    'tipo' => fake()->randomElement(['personal', 'institucional']),
                    'es_principal' => true,
                ]);
            }
            if (fake()->boolean(70)) {
                $empleado->telefonos()->create([
                    'numero' => '+504 '.fake()->numerify('####-####'),
                    'es_principal' => true,
                ]);
            }
        });
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['estado' => EstadoRegistro::Inactivo]);
    }
}
