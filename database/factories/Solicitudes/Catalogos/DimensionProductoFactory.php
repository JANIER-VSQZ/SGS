<?php

namespace Database\Factories\Solicitudes\Catalogos;

use App\Enums\Solicitudes\UnidadMedida;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use Database\Factories\Solicitudes\Concerns\EstadosDeActividad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DimensionProducto> */
class DimensionProductoFactory extends Factory
{
    use EstadosDeActividad;

    protected $model = DimensionProducto::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => 'Formato personalizado '.fake()->bothify('##??'),
            'ancho' => fake()->randomFloat(2, 10, 45),
            'alto' => fake()->randomFloat(2, 15, 60),
            'unidad_medida' => UnidadMedida::CENTIMETROS,
            'activo' => true,
        ];
    }
}
