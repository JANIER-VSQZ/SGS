<?php

namespace Database\Factories\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\Proyecto;
use Database\Factories\Solicitudes\Concerns\EstadosDeActividad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Proyecto> */
class ProyectoFactory extends Factory
{
    use EstadosDeActividad;

    protected $model = Proyecto::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => 'Proyecto piloto de '.fake()->randomElement([
                'seguridad alimentaria', 'adaptación climática', 'participación ciudadana',
                'gestión del riesgo', 'inclusión social', 'desarrollo territorial',
            ]),
            'descripcion' => null,
            'patrocinador_id' => null,
            'activo' => true,
        ];
    }
}
