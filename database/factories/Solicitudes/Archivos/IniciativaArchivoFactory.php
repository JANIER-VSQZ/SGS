<?php

namespace Database\Factories\Solicitudes\Archivos;

use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Archivos\IniciativaArchivo;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use App\Models\Solicitudes\Iniciativas\IniciativaComunicacional;
use Database\Factories\Solicitudes\Concerns\ConsultaCatalogos;
use Database\Factories\Solicitudes\Concerns\EstadosDeVisibilidad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<IniciativaArchivo> */
class IniciativaArchivoFactory extends Factory
{
    use ConsultaCatalogos, EstadosDeVisibilidad;

    protected $model = IniciativaArchivo::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'iniciativa_id' => IniciativaComunicacional::factory(),
            'uso_archivo_id' => fn (): int => $this->idCatalogo(UsoArchivo::query()->where('codigo', 'contexto'), 'el uso de archivo contexto'),
            'archivo_id' => Archivo::factory(),
            'es_interno' => true,
        ];
    }
}
