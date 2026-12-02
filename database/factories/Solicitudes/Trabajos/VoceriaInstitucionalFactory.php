<?php

namespace Database\Factories\Solicitudes\Trabajos;

use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\Solicitudes\Trabajos\VoceriaInstitucional;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VoceriaInstitucional> */
class VoceriaInstitucionalFactory extends Factory
{
    protected $model = VoceriaInstitucional::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'cobertura_id' => DetalleCobertura::factory(),
            'nombre' => fake()->name(),
            'cargo' => 'Coordinación de proyectos comunitarios',
            'disponibilidad' => 'Durante la apertura del encuentro.',
        ];
    }
}
