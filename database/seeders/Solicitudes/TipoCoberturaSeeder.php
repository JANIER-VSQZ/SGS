<?php

namespace Database\Seeders\Solicitudes;

use App\Models\Solicitudes\Catalogos\TipoCobertura;
use Illuminate\Database\Seeder;

class TipoCoberturaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tiposCobertura = [
            'Fotográfica' => 'Captura de fotografías de las actividades y sus participantes.',
            'Audiovisual' => 'Registro de las actividades en video y audio.',
            'Periodística' => 'Recopilación de información y redacción de notas sobre la actividad.',
            'Entrevistas y testimonios' => 'Registro de declaraciones y experiencias de participantes.',
            'Transmisión en vivo' => 'Difusión de la actividad en tiempo real.',
            'Cobertura para redes sociales' => 'Producción de contenidos sobre la actividad para redes sociales.',
            'Documental' => 'Registro de actividades, contexto y testimonios para una pieza documental.',
        ];

        foreach ($tiposCobertura as $nombre => $descripcion) {
            TipoCobertura::query()->firstOrCreate(
                ['nombre' => $nombre],
                ['descripcion' => $descripcion],
            );
        }
    }
}
