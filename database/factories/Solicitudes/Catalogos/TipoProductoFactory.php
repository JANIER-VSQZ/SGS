<?php

namespace Database\Factories\Solicitudes\Catalogos;

use App\Models\Solicitudes\Catalogos\TipoProducto;
use Database\Factories\Solicitudes\Concerns\EstadosDeActividad;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TipoProducto> */
class TipoProductoFactory extends Factory
{
    use EstadosDeActividad;

    protected $model = TipoProducto::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'nombre' => 'Pieza institucional '.fake()->bothify('##??'),
            'descripcion' => 'Pieza gráfica ficticia para actividades comunitarias.',
            'activo' => true,
        ];
    }
}
