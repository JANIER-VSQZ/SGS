<?php

namespace Database\Factories\Solicitudes\Archivos;

use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Archivos\RecursoComunicacional;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use Database\Factories\Solicitudes\Concerns\ConsultaCatalogos;
use Database\Factories\Solicitudes\Concerns\EstadosDeActividad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RecursoComunicacional> */
class RecursoComunicacionalFactory extends Factory
{
    use ConsultaCatalogos, EstadosDeActividad;

    protected $model = RecursoComunicacional::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'archivo_id' => Archivo::factory(),
            'uso_archivo_id' => fn (): int => $this->idCatalogo(UsoArchivo::query()->where('codigo', 'manual_marca'), 'el uso de archivo manual_marca'),
            'proyecto_id' => null,
            'nombre' => 'Manual de identidad visual de prueba',
            'descripcion' => 'Guía ficticia para preparar materiales de comunicación institucional.',
            'activo' => true,
        ];
    }

    public function institucional(): static
    {
        return $this->state(['proyecto_id' => null]);
    }
}
