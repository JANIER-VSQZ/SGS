<?php

namespace Database\Seeders\Solicitudes;

use App\Models\Solicitudes\Catalogos\ModalidadCobertura;
use Illuminate\Database\Seeder;

class ModalidadCoberturaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modalidades = [
            'Presencial' => 'Cobertura realizada físicamente en el lugar de la actividad.',
            'Virtual' => 'Cobertura realizada mediante plataformas digitales.',
            'Híbrida' => 'Combina actividades presenciales y virtuales.',
        ];

        foreach ($modalidades as $nombre => $descripcion) {
            ModalidadCobertura::query()->firstOrCreate(
                ['nombre' => $nombre],
                ['descripcion' => $descripcion],
            );
        }
    }
}
