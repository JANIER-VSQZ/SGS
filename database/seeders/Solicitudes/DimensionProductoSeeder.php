<?php

namespace Database\Seeders\Solicitudes;

use App\Enums\Solicitudes\UnidadMedida;
use App\Models\Solicitudes\Catalogos\DimensionProducto;
use Illuminate\Database\Seeder;

class DimensionProductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $dimensiones = [
            'Post cuadrado' => [1080, 1080, UnidadMedida::PIXELES],
            'Post vertical' => [1080, 1350, UnidadMedida::PIXELES],
            'Post horizontal' => [1200, 630, UnidadMedida::PIXELES],
            'Historia o reel' => [1080, 1920, UnidadMedida::PIXELES],
            'Full HD horizontal' => [1920, 1080, UnidadMedida::PIXELES],
            'Miniatura de video' => [1280, 720, UnidadMedida::PIXELES],
            'Presentación panorámica' => [1920, 1080, UnidadMedida::PIXELES],
            'Hoja carta' => ['8.50', 11, UnidadMedida::PULGADAS],
            'Hoja legal' => ['8.50', 14, UnidadMedida::PULGADAS],
            'A3' => [297, 420, UnidadMedida::MILIMETROS],
            'A4' => [210, 297, UnidadMedida::MILIMETROS],
            'A5' => [148, 210, UnidadMedida::MILIMETROS],
            'A6' => [105, 148, UnidadMedida::MILIMETROS],
            'Tarjeta de presentación' => [9, 5, UnidadMedida::CENTIMETROS],
            'Roll up' => [85, 200, UnidadMedida::CENTIMETROS],
            'Banner pequeño' => [100, 50, UnidadMedida::CENTIMETROS],
            'Banner mediano' => [150, 100, UnidadMedida::CENTIMETROS],
            'Banner grande' => [200, 100, UnidadMedida::CENTIMETROS],
            'Manta publicitaria' => [300, 100, UnidadMedida::CENTIMETROS],
        ];

        foreach ($dimensiones as $nombre => [$ancho, $alto, $unidad]) {
            DimensionProducto::query()->firstOrCreate(
                ['nombre' => $nombre],
                ['ancho' => $ancho, 'alto' => $alto, 'unidad_medida' => $unidad],
            );
        }
    }
}
