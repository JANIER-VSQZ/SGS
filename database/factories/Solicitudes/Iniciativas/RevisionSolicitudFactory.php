<?php

declare(strict_types=1);

namespace Database\Factories\Solicitudes\Iniciativas;

use App\Enums\Solicitudes\CodigoEstadoAprobacion;
use App\Models\Solicitudes\Iniciativas\RevisionSolicitud;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RevisionSolicitud> */
class RevisionSolicitudFactory extends Factory
{
    protected $model = RevisionSolicitud::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'solicitud_id' => Solicitud::factory()->for(User::factory(), 'solicitante'),
            'revisor_id' => User::factory(),
            'ronda' => 1,
            'version_revisada' => 0,
            'decision' => CodigoEstadoAprobacion::REQUIERE_CAMBIOS,
        ];
    }
}
