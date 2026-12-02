<?php

namespace Database\Factories\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\Plataforma;
use Database\Factories\Solicitudes\Concerns\EstadosDeActividad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plataforma> */
class PlataformaFactory extends Factory
{
    use EstadosDeActividad;

    protected $model = Plataforma::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => 'Canal de prueba '.fake()->bothify('##??'),
            'activo' => true,
        ];
    }
}
