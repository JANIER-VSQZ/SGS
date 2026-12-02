<?php

namespace Database\Factories\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\Prioridad;
use Database\Factories\Solicitudes\Concerns\EstadosDeActividad;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Prioridad> */
class PrioridadFactory extends Factory
{
    use EstadosDeActividad;

    protected $model = Prioridad::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => 'Prioridad de prueba',
            'codigo' => 'prueba-'.Str::uuid(),
            'nivel' => fake()->numberBetween(5, 20),
            'activo' => true,
        ];
    }
}
