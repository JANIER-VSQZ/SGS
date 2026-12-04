<?php

namespace Database\Factories\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\UsoArchivo;
use Database\Factories\Solicitudes\Concerns\EstadosDeActividad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<UsoArchivo> */
class UsoArchivoFactory extends Factory
{
    use EstadosDeActividad;

    protected $model = UsoArchivo::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => fake()->words(3, true),
            'codigo' => fake()->unique()->lexify('uso_????????'),
            'activo' => true,
        ];
    }
}
