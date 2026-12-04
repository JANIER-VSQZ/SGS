<?php

namespace Database\Seeders\Solicitudes;

use App\Models\Solicitudes\Catalogos\UsoArchivo;
use Illuminate\Database\Seeder;

class UsoArchivoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $usosArchivo = [
            'agenda' => 'Agenda de actividad',
            'nota_conceptual' => 'Nota conceptual',
            'linea_grafica' => 'Línea gráfica',
            'terminos_referencia' => 'Términos de referencia',
            'contexto' => 'Documento de contexto',
            'guion' => 'Guion',
            'guion_tecnico' => 'Guion técnico',
            'storyboard' => 'Storyboard',
            'contenido_textual' => 'Contenido textual',
            'referencia_visual' => 'Referencia visual',
            'logotipo' => 'Logotipo',
            'manual_marca' => 'Manual de marca',
            'fotografias_referencia' => 'Fotografías de referencia',
            'fotografias_originales' => 'Fotografías originales',
            'fotografias_editadas' => 'Fotografías editadas',
            'video_original' => 'Video original',
            'video_final' => 'Video final',
            'audio' => 'Audio',
            'musica' => 'Música',
            'archivo_editable' => 'Archivo editable',
            'borrador' => 'Borrador',
            'producto_final' => 'Producto final',
            'archivo_impresion' => 'Archivo para impresión',
            'informe_cobertura' => 'Informe de cobertura',
            'evidencia_publicacion' => 'Evidencia de publicación',
            'autorizacion' => 'Documento de autorización',
            'otro' => 'Otro archivo',
        ];

        foreach ($usosArchivo as $codigo => $nombre) {
            UsoArchivo::query()->firstOrCreate(['codigo' => $codigo], ['nombre' => $nombre]);
        }
    }
}
