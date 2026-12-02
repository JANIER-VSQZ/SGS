<?php

namespace Database\Factories\Solicitudes\Archivos;

use App\Enums\Solicitudes\AmbitoArchivo;
use App\Models\Solicitudes\Archivos\EntregableArchivo;
use App\Models\Solicitudes\Entregables\EntregableTrabajo;
use Database\Factories\Solicitudes\Concerns\ArchivosPorUso;
use Database\Factories\Solicitudes\Concerns\ConsultaCatalogos;
use Database\Factories\Solicitudes\Concerns\EstadosDeVisibilidad;
use Illuminate\Database\Eloquent\Factories\Factory;
use InvalidArgumentException;

/** @extends Factory<EntregableArchivo> */
class EntregableArchivoFactory extends Factory
{
    use ArchivosPorUso, ConsultaCatalogos, EstadosDeVisibilidad;

    protected $model = EntregableArchivo::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'entregable_id' => EntregableTrabajo::factory(),
            'uso_archivo_id' => fn (array $atributos): int => $this->usoDeTrabajo(
                (int) EntregableTrabajo::query()->whereKey($atributos['entregable_id'])->firstOrFail()->trabajo_id,
                AmbitoArchivo::ENTREGABLE,
            ),
            'archivo_id' => fn (array $atributos): ArchivoFactory => $this->archivoPorUso((int) $atributos['uso_archivo_id']),
            'es_interno' => true,
            'version' => 1,
            'version_anterior_id' => null,
        ];
    }

    public function siguienteDe(EntregableArchivo $anterior): static
    {
        if (! $anterior->exists || $anterior->versionSiguiente()->exists()) {
            throw new InvalidArgumentException('La versión anterior debe estar guardada y ser la última de la cadena.');
        }

        return $this->state([
            'entregable_id' => $anterior->entregable_id,
            'uso_archivo_id' => $anterior->uso_archivo_id,
            'es_interno' => $anterior->es_interno,
            'version' => $anterior->version + 1,
            'version_anterior_id' => $anterior->getKey(),
        ]);
    }

    public function configure(): static
    {
        return $this->afterMaking(function (EntregableArchivo $version): void {
            if ($version->version_anterior_id === null && $version->version === 1) {
                return;
            }

            $anterior = $version->versionAnterior()->first();

            if ($anterior === null
                || (int) $version->entregable_id !== (int) $anterior->entregable_id
                || (int) $version->uso_archivo_id !== (int) $anterior->uso_archivo_id
                || $version->version !== $anterior->version + 1) {
                throw new InvalidArgumentException('La versión debe suceder a otra del mismo entregable y uso de archivo.');
            }
        });
    }
}
