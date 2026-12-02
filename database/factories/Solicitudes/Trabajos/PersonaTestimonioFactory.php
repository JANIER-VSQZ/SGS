<?php

namespace Database\Factories\Solicitudes\Trabajos;

use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\Solicitudes\Trabajos\PersonaTestimonio;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PersonaTestimonio> */
class PersonaTestimonioFactory extends Factory
{
    protected $model = PersonaTestimonio::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'cobertura_id' => DetalleCobertura::factory(),
            'nombre' => fake()->name(),
            'rol' => 'Participante del taller',
            'organizacion' => 'Red Comunitaria de Prueba',
            'dato_contacto' => fake()->userName().'@example.test',
            'responsable_enlace' => 'Equipo de enlace comunitario',
        ];
    }
}
