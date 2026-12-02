<?php

namespace Database\Factories\Solicitudes\Concerns;

use App\Models\Solicitudes\Archivos\Archivo;
use App\Models\Solicitudes\Catalogos\UsoArchivo;
use Database\Factories\Solicitudes\Archivos\ArchivoFactory;

trait ArchivosPorUso
{
    protected function archivoPorUso(int $usoArchivoId): ArchivoFactory
    {
        $codigo = UsoArchivo::query()->findOrFail($usoArchivoId)->codigo;
        $archivo = Archivo::factory();

        return match ($codigo) {
            'video_original', 'video_final' => $archivo->video(),
            'audio', 'musica' => $archivo->audio(),
            'archivo_editable' => $archivo->editable(),
            'referencia_visual', 'logotipo', 'fotografias_referencia', 'fotografias_originales', 'fotografias_editadas' => $archivo->imagen(),
            default => $archivo,
        };
    }
}
