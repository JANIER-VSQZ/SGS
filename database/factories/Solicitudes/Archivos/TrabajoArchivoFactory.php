<?php

namespace Database\Factories\Solicitudes\Archivos;

use App\Enums\Solicitudes\AmbitoArchivo;
use App\Models\Solicitudes\Archivos\TrabajoArchivo;
use App\Models\Solicitudes\Trabajos\TrabajoComunicacional;
use Database\Factories\Solicitudes\Concerns\ArchivosPorUso;
use Database\Factories\Solicitudes\Concerns\ConsultaCatalogos;
use Database\Factories\Solicitudes\Concerns\EstadosDeVisibilidad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrabajoArchivo> */
class TrabajoArchivoFactory extends Factory
{
    use ArchivosPorUso, ConsultaCatalogos, EstadosDeVisibilidad;

    protected $model = TrabajoArchivo::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'trabajo_id' => TrabajoComunicacional::factory(),
            'uso_archivo_id' => fn (array $atributos): int => $this->usoDeTrabajo((int) $atributos['trabajo_id'], AmbitoArchivo::TRABAJO),
            'archivo_id' => fn (array $atributos): ArchivoFactory => $this->archivoPorUso((int) $atributos['uso_archivo_id']),
            'es_interno' => true,
        ];
    }
}
