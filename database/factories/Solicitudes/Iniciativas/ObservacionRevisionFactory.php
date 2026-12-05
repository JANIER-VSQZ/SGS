<?php

declare(strict_types=1);

namespace Database\Factories\Solicitudes\Iniciativas;

use App\Models\Solicitudes\Iniciativas\ObservacionRevision;
use App\Models\Solicitudes\Iniciativas\RevisionSolicitud;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ObservacionRevision> */
class ObservacionRevisionFactory extends Factory
{
    protected $model = ObservacionRevision::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'revision_id' => RevisionSolicitud::factory(),
            'tipo' => 'general',
            'descripcion' => fake()->sentence(),
        ];
    }
}
