<?php

namespace Database\Seeders\Solicitudes;

use App\Models\Solicitudes\Catalogos\TipoProducto;
use Illuminate\Database\Seeder;

class TipoProductoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tiposProducto = [
            'Post para redes sociales',
            'Historia para redes sociales',
            'Carrusel',
            'Infografía',
            'Portada para redes sociales',
            'Invitación digital',
            'Banner web',
            'Miniatura de video',

            'Afiche',
            'Banner impreso',
            'Roll up',
            'Volante',
            'Trifolio',
            'Diploma',
            'Certificado',
            'Tarjeta de presentación',
            'Manta publicitaria',
            'Brochure',

            'Presentación',
            'Informe diagramado',
            'Memoria institucional',
            'Manual',
            'Boletín',
            'Ficha informativa',
            'Plantilla institucional',

            'Logotipo',
            'Identidad gráfica',
            'Material promocional',
            'Ilustración',
            'Señalética',
            'Otro producto gráfico',
        ];

        foreach ($tiposProducto as $nombre) {
            TipoProducto::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
