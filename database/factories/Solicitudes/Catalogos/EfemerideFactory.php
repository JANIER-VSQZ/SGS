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
        $fecha = now()->addDays(fake()->numberBetween(1, 90));

        return [
            'nombre' => fake()->randomElement([
                'Jornada de protección ambiental', 'Semana de la inclusión social',
                'Encuentro sobre seguridad alimentaria', 'Día de la participación comunitaria',
            ]),
            'descripcion' => 'Conmemoración ficticia para coordinar actividades de sensibilización.',
            'fecha' => null,
            'dia' => $fecha->day,
            'mes' => $fecha->month,
            'dias_anticipacion' => 0,
            'proyecto_id' => Proyecto::factory(),
            'es_recurrente' => true,
            'activo' => true,
        ];
    }

    public function recurrente(): static
    {
        return $this->state(fn () => [
            'es_recurrente' => true,
            'fecha' => null,
            'dia' => fake()->numberBetween(1, 28),
            'mes' => fake()->numberBetween(1, 12),
        ]);
    }

    public function noRecurrente(): static
    {
        return $this->state(fn () => [
            'es_recurrente' => false,
            'fecha' => now()->addDays(fake()->numberBetween(1, 90))->toDateString(),
            'dia' => null,
            'mes' => null,
        ]);
    }

    public function institucional(): static
    {
        return $this->state(['proyecto_id' => null]);
    }
}
