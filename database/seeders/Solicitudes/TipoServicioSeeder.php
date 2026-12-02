<?php

namespace Database\Seeders\Solicitudes;

use App\Enums\Solicitudes\CodigoTipoServicio;
use App\Models\Solicitudes\Catalogos\TipoServicio;
use Illuminate\Database\Seeder;

class TipoServicioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tiposServicio = [
            [
                CodigoTipoServicio::COBERTURA,
                'Cobertura comunicacional',
                'Registro y difusión de actividades mediante fotografía, video o contenidos periodísticos.',
            ],
            [
                CodigoTipoServicio::VIDEO,
                'Producción y edición de video',
                'Planificación, grabación y edición de piezas de video institucionales.',
            ],
            [
                CodigoTipoServicio::PRODUCTO_GRAFICO,
                'Creación y edición de productos gráficos',
                'Diseño y adaptación de piezas gráficas para medios digitales e impresos.',
            ],
        ];

        foreach ($tiposServicio as [$codigo, $nombre, $descripcion]) {
            TipoServicio::query()->firstOrCreate(
                ['codigo' => $codigo],
                ['nombre' => $nombre, 'descripcion' => $descripcion],
            );
        }
    }
}
