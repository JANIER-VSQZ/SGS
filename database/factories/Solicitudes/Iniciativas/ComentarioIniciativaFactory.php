<?php

namespace Database\Factories\Solicitudes\Iniciativas;

use App\Models\Solicitudes\Iniciativas\ComentarioIniciativa;
use Database\Factories\Solicitudes\Concerns\ContextoDeIniciativa;
use Database\Factories\Solicitudes\Concerns\EstadosDeVisibilidad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ComentarioIniciativa> */
class ComentarioIniciativaFactory extends Factory
{
    use ContextoDeIniciativa, EstadosDeVisibilidad;

    protected $model = ComentarioIniciativa::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            ...$this->contextoDeIniciativa(),
            'es_interno' => true,
            'comentario' => fake()->randomElement([
                'El equipo comunitario confirmó el horario de apertura.',
                'Revisemos la redacción de la convocatoria antes de difundirla.',
                'Las organizaciones participantes podrán revisar el material el viernes.',
            ]),
        ];
    }
}
