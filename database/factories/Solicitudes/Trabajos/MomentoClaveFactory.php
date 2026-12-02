<?php

namespace Database\Factories\Solicitudes\Trabajos;

use App\Models\Solicitudes\Trabajos\DetalleCobertura;
use App\Models\Solicitudes\Trabajos\MomentoClave;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;

/** @extends Factory<MomentoClave> */
class MomentoClaveFactory extends Factory
{
    protected $model = MomentoClave::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'cobertura_id' => DetalleCobertura::factory(),
            'nombre' => 'Apertura y presentación de participantes',
            'descripcion' => 'La facilitación presenta los objetivos del taller comunitario.',
            'fecha_inicio' => fn (array $atributos): CarbonInterface => Date::parse(DetalleCobertura::query()
                ->whereKey($atributos['cobertura_id'])->firstOrFail()->fecha_inicio_evento),
            'fecha_fin' => null,
        ];
    }
}
