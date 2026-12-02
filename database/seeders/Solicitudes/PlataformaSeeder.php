<?php

namespace Database\Seeders\Solicitudes;

use App\Models\Solicitudes\Catalogos\Plataforma;
use Illuminate\Database\Seeder;

class PlataformaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plataformas = [
            'Facebook',
            'Instagram',
            'YouTube',
            'TikTok',
            'LinkedIn',
            'X',
            'Sitio web institucional',
            'WhatsApp',
            'Boletín electrónico',
            'Medios de comunicación externos',
            'Otra plataforma',
        ];

        foreach ($plataformas as $nombre) {
            Plataforma::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
