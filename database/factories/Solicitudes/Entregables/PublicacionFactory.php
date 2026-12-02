<?php

namespace Database\Factories\Solicitudes\Entregables;

use App\Enums\Solicitudes\EstadoPublicacion;
use App\Models\Solicitudes\Catalogos\Plataforma;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use App\Models\Solicitudes\Entregables\Publicacion;
use App\Models\User;
use Database\Factories\Solicitudes\Concerns\ConsultaCatalogos;
use Illuminate\Database\Eloquent\Factories\Factory;
use InvalidArgumentException;

use function Illuminate\Support\enum_value;

/** @extends Factory<Publicacion> */
class PublicacionFactory extends Factory
{
    use ConsultaCatalogos;

    protected $model = Publicacion::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'estado' => EstadoPublicacion::PENDIENTE,
            'plataforma_id' => fn (): int => $this->idCatalogo(Plataforma::query()->where('nombre', 'Sitio web institucional'), 'la plataforma Sitio web institucional'),
            'entregable_id' => function (array $atributos): EntregableTrabajoFactory {
                $entregable = EntregableTrabajo::factory()->paraPublicacion();

                return enum_value($atributos['estado']) === EstadoPublicacion::PUBLICADA->value
                    ? $entregable->terminado()
                    : $entregable;
            },
            'fecha_publicacion' => fn (array $atributos) => enum_value($atributos['estado']) === EstadoPublicacion::PUBLICADA->value ? now() : null,
            'fecha_programada' => fn (array $atributos) => $atributos['fecha_publicacion'] ?? now()->addDays(2),
            'publicado_por' => fn (array $atributos) => enum_value($atributos['estado']) === EstadoPublicacion::PUBLICADA->value ? User::factory() : null,
            'url_publicacion' => fn (array $atributos): ?string => enum_value($atributos['estado']) === EstadoPublicacion::PUBLICADA->value
                ? 'https://comunicaciones.example.test/publicaciones/'.fake()->uuid()
                : null,
            'texto_publicacion' => 'Compartimos los aprendizajes del encuentro de organizaciones comunitarias.',
        ];
    }

    public function pendiente(): static
    {
        return $this->state(['estado' => EstadoPublicacion::PENDIENTE]);
    }

    public function programada(): static
    {
        return $this->state(['estado' => EstadoPublicacion::PROGRAMADA]);
    }

    public function publicada(): static
    {
        return $this->state(['estado' => EstadoPublicacion::PUBLICADA]);
    }

    public function cancelada(): static
    {
        return $this->state(['estado' => EstadoPublicacion::CANCELADA]);
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Publicacion $publicacion): void {
            if (! $publicacion->entregable()->firstOrFail()->requierePublicacion()) {
                throw new InvalidArgumentException('La publicación requiere un entregable marcado para publicación.');
            }
        });
    }
}
