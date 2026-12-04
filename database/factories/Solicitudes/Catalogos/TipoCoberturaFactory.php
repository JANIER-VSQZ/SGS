<?php

namespace Database\Factories\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\TipoCobertura;
use Database\Factories\Solicitudes\Concerns\EstadosDeActividad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TipoCobertura> */
class TipoCoberturaFactory extends Factory
{
    use EstadosDeActividad;

    protected $model = TipoCobertura::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => fake()->unique()->words(3, true),
            'descripcion' => fake()->sentence(),
            'activo' => true,
        ];
    }
}
