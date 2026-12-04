<?php

namespace App\Actions\Solicitudes\Proyectos;

use App\Models\Solicitudes\Catalogos\Proyecto;

class ActualizarProyecto
{
    /** @param array{nombre: string, descripcion?: string|null, patrocinador_id?: int|null, fecha_finalizacion?: string|null} $datos */
    public function execute(Proyecto $proyecto, array $datos): Proyecto
    {
        $proyecto->update($datos);

        return $proyecto;
    }
}
