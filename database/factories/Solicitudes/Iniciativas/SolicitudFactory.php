<?php

namespace Database\Factories\Solicitudes\Iniciativas;

use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use App\Models\Solicitudes\Iniciativas\Solicitud;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;
use InvalidArgumentException;

/** @extends Factory<Solicitud> */
class SolicitudFactory extends Factory
{
    protected $model = Solicitud::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'iniciativa_id' => IniciativaComunicacional::factory()->deSolicitud(),
            'solicitante_id' => null,
            'fecha_envio' => function (array $atributos): CarbonInterface {
                $registro = IniciativaComunicacional::query()->whereKey($atributos['iniciativa_id'])->value('created_at');

                return now()->subWeek()->max(Date::parse($registro));
            },
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Solicitud $solicitud): void {
            if (! $solicitud->iniciativa()->firstOrFail()->esSolicitud()) {
                throw new InvalidArgumentException('La solicitud requiere una iniciativa con origen solicitud.');
            }
        });
    }
}
