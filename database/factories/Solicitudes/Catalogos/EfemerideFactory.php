<?php

namespace Database\Factories\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\Efemeride;
use App\Models\Solicitudes\Catalogos\Proyecto;
use Database\Factories\Solicitudes\Concerns\EstadosDeActividad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Efemeride> */
class EfemerideFactory extends Factory
{
    use EstadosDeActividad;

    protected $model = Efemeride::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => fake()->randomElement([
                'Jornada de protección ambiental', 'Semana de la inclusión social',
                'Encuentro sobre seguridad alimentaria', 'Día de la participación comunitaria',
            ]),
            'descripcion' => 'Conmemoración ficticia para coordinar actividades de sensibilización.',
            'fecha' => now()->addDays(fake()->numberBetween(1, 90))->toDateString(),
            'proyecto_id' => Proyecto::factory(),
            'es_recurrente' => true,
            'activo' => true,
        ];
    }

    public function recurrente(): static
    {
        return $this->state(['es_recurrente' => true]);
    }

    public function noRecurrente(): static
    {
        return $this->state(['es_recurrente' => false]);
    }

    public function institucional(): static
    {
        return $this->state(['proyecto_id' => null]);
    }
}
