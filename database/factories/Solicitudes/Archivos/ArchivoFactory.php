<?php

namespace Database\Factories\Solicitudes\Archivos;

use App\Enums\Solicitudes\TipoAlmacenamiento;
use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

use function Illuminate\Support\enum_value;

/** @extends Factory<Archivo> */
class ArchivoFactory extends Factory
{
    protected $model = Archivo::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'subido_por' => User::factory(),
            'tipo_almacenamiento' => TipoAlmacenamiento::ADMINISTRADO,
            ...$this->formato('pdf', 'application/pdf', 50_000, 2_000_000),
            'nombre_original' => fn (array $atributos): string => 'material-comunitario.'.$atributos['extension'],
            'ruta_archivo' => fn (array $atributos): ?string => enum_value($atributos['tipo_almacenamiento']) === TipoAlmacenamiento::ADMINISTRADO->value
                ? 'pruebas/solicitudes/'.Str::uuid().'/'.$atributos['nombre_original']
                : null,
            'disco' => fn (array $atributos): ?string => enum_value($atributos['tipo_almacenamiento']) === TipoAlmacenamiento::ADMINISTRADO->value
                ? 'local'
                : null,
            'hash_sha256' => fn (array $atributos): ?string => $atributos['ruta_archivo'] !== null
                ? hash('sha256', $atributos['ruta_archivo'])
                : null,
            'url_externa' => fn (array $atributos): ?string => enum_value($atributos['tipo_almacenamiento']) === TipoAlmacenamiento::ENLACE_EXTERNO->value
                ? 'https://archivos.example.test/'.Str::uuid().'/'.rawurlencode($atributos['nombre_original'])
                : null,
            'proveedor' => fn (array $atributos): ?string => $atributos['url_externa'] !== null ? 'Repositorio de prueba' : null,
        ];
    }

    public function administrado(): static
    {
        return $this->state(['tipo_almacenamiento' => TipoAlmacenamiento::ADMINISTRADO]);
    }

    public function externo(): static
    {
        return $this->state(['tipo_almacenamiento' => TipoAlmacenamiento::ENLACE_EXTERNO]);
    }

    public function documento(): static
    {
        return $this->state($this->formato('pdf', 'application/pdf', 50_000, 2_000_000));
    }

    public function imagen(): static
    {
        return $this->state($this->formato('jpg', 'image/jpeg', 100_000, 5_000_000));
    }

    public function video(): static
    {
        return $this->state($this->formato('mp4', 'video/mp4', 5_000_000, 80_000_000));
    }

    public function audio(): static
    {
        return $this->state($this->formato('mp3', 'audio/mpeg', 200_000, 8_000_000));
    }

    public function editable(): static
    {
        return $this->state($this->formato('psd', 'image/vnd.adobe.photoshop', 2_000_000, 25_000_000));
    }

    /** @return array{extension: string, mime_type: string, tamano_bytes: int} */
    private function formato(string $extension, string $mime, int $tamanoMinimo, int $tamanoMaximo): array
    {
        return [
            'extension' => $extension,
            'mime_type' => $mime,
            'tamano_bytes' => fake()->numberBetween($tamanoMinimo, $tamanoMaximo),
        ];
    }
}
