<?php

namespace Database\Factories\Solicitudes\Trabajos;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Enums\Solicitudes\OrientacionVideo;
use App\Enums\Solicitudes\TipoProduccionVideo;
use App\Models\Solicitudes\Trabajos\DetalleVideo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Database\Factories\Solicitudes\Concerns\ConsultaCatalogos;
use Illuminate\Database\Eloquent\Factories\Factory;

use function Illuminate\Support\enum_value;

/** @extends Factory<DetalleVideo> */
class DetalleVideoFactory extends Factory
{
    use ConsultaCatalogos;

    protected $model = DetalleVideo::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trabajo_id' => TrabajoComunicacional::factory()->deVideo(),
            'duracion_estimada_segundos' => fake()->numberBetween(30, 180),
            'formato_video' => 'mp4',
            'requiere_subtitulos' => true,
            'requiere_locucion' => fake()->boolean(),
            'tipo_produccion' => TipoProduccionVideo::PRODUCCION_EDICION,
            'requiere_grabacion' => fn (array $atributos): bool => enum_value($atributos['tipo_produccion']) !== TipoProduccionVideo::EDICION->value,
            ...$this->formato(OrientacionVideo::HORIZONTAL),
        ];
    }

    public function horizontal(): static
    {
        return $this->state($this->formato(OrientacionVideo::HORIZONTAL));
    }

    public function vertical(): static
    {
        return $this->state($this->formato(OrientacionVideo::VERTICAL));
    }

    public function cuadrado(): static
    {
        return $this->state($this->formato(OrientacionVideo::CUADRADO));
    }

    public function deProduccion(): static
    {
        return $this->state(['tipo_produccion' => TipoProduccionVideo::PRODUCCION]);
    }

    public function deEdicion(): static
    {
        return $this->state(['tipo_produccion' => TipoProduccionVideo::EDICION]);
    }

    public function deProduccionYEdicion(): static
    {
        return $this->state(['tipo_produccion' => TipoProduccionVideo::PRODUCCION_EDICION]);
    }

    /** @return array{orientacion: OrientacionVideo, resolucion: string, relacion_aspecto: string} */
    private function formato(OrientacionVideo $orientacion): array
    {
        [$resolucion, $relacion] = match ($orientacion) {
            OrientacionVideo::HORIZONTAL => ['1920x1080', '16:9'],
            OrientacionVideo::VERTICAL => ['1080x1920', '9:16'],
            OrientacionVideo::CUADRADO => ['1080x1080', '1:1'],
        };

        return ['orientacion' => $orientacion, 'resolucion' => $resolucion, 'relacion_aspecto' => $relacion];
    }

    public function configure(): static
    {
        return $this->afterMaking(fn (DetalleVideo $detalle) => $this->comprobarServicio((int) $detalle->trabajo_id, CodigoTipoServicio::VIDEO));
    }
}
